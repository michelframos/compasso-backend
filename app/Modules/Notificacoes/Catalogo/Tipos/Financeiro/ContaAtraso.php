<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Financeiro;

use App\Models\Conta;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class ContaAtraso extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'conta_atraso';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Aviso de atraso';
    }

    public function descricao(): string
    {
        return 'Cobra parcelas vencidas e não pagas, repetindo no intervalo configurado.';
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
            'valor' => 'Valor em aberto',
            'vencimento' => 'Data de vencimento',
            'dias_atraso' => 'Dias de atraso',
            'descricao' => 'Descrição da conta',
        ];
    }

    public function camposComuns(): array
    {
        return [
            'dias_antecedencia' => 'Começar a avisar após (dias de atraso)',
            'intervalo_repeticao' => 'Reenviar a cada (dias)',
            'max_repeticoes' => 'Máximo de envios por parcela (vazio = ilimitado)',
            'horario_envio' => 'Horário de envio',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}. Identificamos um atraso de {dias_atraso} dias na parcela de {valor} com vencimento em {vencimento}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'valor' => 'R$ 250,00', 'vencimento' => '10/12/2026', 'dias_atraso' => '5', 'descricao' => 'Mensalidade Dezembro'];
    }

    public function suportaIncremental(): bool
    {
        return true;
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $limite = Carbon::today()->subDays(max(1, (int) $config->dias_antecedencia) - 1);

        $contas = Conta::query()
            ->with(['aluno.usuario', 'aluno.responsaveis.usuario', 'matricula.aluno.usuario', 'matricula.aluno.responsaveis.usuario', 'pagamentos'])
            ->whereIn('tipo', ['receita', 'receber'])
            ->where('notificar', true)
            ->whereIn('status', ['vencido', 'pendente', 'pago_parcialmente'])
            ->whereDate('data_vencimento', '<', $limite)
            ->when($alteradosDesde, fn ($q) => $q->where(fn ($q) => $q->where('created_at', '>', $alteradosDesde)->orWhere('updated_at', '>', $alteradosDesde)))
            ->get();

        foreach ($contas as $conta) {
            $aluno = $conta->aluno ?? $conta->matricula?->aluno;

            yield Envio::sobre($conta, $this->destinatarios->doAluno($aluno, $this->publico($config)), [
                'aluno' => (string) ($aluno?->usuario?->nome ?? $aluno?->nome ?? ''),
                'valor' => self::moeda($conta->saldoDevedor()),
                'vencimento' => self::data($conta->data_vencimento),
                'dias_atraso' => (string) (int) Carbon::parse($conta->data_vencimento)->diffInDays(Carbon::today()),
                'descricao' => (string) $conta->descricao,
            ]);
        }
    }
}
