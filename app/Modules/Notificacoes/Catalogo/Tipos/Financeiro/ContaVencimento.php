<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Financeiro;

use App\Models\Conta;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class ContaVencimento extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'conta_vencimento';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Aviso de vencimento';
    }

    public function descricao(): string
    {
        return 'Lembra o aluno ou responsável de uma mensalidade ou parcela que está para vencer.';
    }

    public function categoria(): string
    {
        return 'financeiro';
    }

    public function moduloRequerido(): ?string
    {
        return 'financeiro';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_RESPONSAVEIS];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'valor' => 'Valor da parcela',
            'vencimento' => 'Data de vencimento',
            'descricao' => 'Descrição da conta',
        ];
    }

    public function camposComuns(): array
    {
        return [
            'dias_antecedencia' => 'Avisar com antecedência de (dias)',
            'intervalo_repeticao' => 'Reenviar a cada (dias)',
            'max_repeticoes' => 'Máximo de envios por parcela (vazio = ilimitado)',
            'horario_envio' => 'Horário de envio',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! Lembramos que a parcela de {valor} referente a {aluno} vence em {vencimento}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'valor' => 'R$ 250,00', 'vencimento' => '10/01/2027', 'descricao' => 'Mensalidade Janeiro'];
    }

    public function suportaIncremental(): bool
    {
        return true;
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $contas = Conta::query()
            ->with(['aluno.usuario', 'aluno.responsaveis.usuario', 'matricula.aluno.usuario', 'matricula.aluno.responsaveis.usuario'])
            ->whereIn('tipo', ['receita', 'receber'])
            ->where('notificar', true)
            ->whereIn('status', ['pendente', 'pago_parcialmente'])
            ->whereDate('data_vencimento', '>=', Carbon::today())
            ->whereDate('data_vencimento', '<=', Carbon::today()->addDays((int) $config->dias_antecedencia))
            ->when($alteradosDesde, fn ($q) => $q->where(fn ($q) => $q->where('created_at', '>', $alteradosDesde)->orWhere('updated_at', '>', $alteradosDesde)))
            ->get();

        foreach ($contas as $conta) {
            $aluno = $conta->aluno ?? $conta->matricula?->aluno;

            yield Envio::sobre($conta, $this->destinatarios->doAluno($aluno, $this->publico($config)), [
                'aluno' => (string) ($aluno?->usuario?->nome ?? $aluno?->nome ?? ''),
                'valor' => self::moeda($conta->saldoDevedor()),
                'vencimento' => self::data($conta->data_vencimento),
                'descricao' => (string) $conta->descricao,
            ]);
        }
    }
}
