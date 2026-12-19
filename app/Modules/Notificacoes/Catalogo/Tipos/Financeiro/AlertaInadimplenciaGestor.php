<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Financeiro;

use App\Models\Conta;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class AlertaInadimplenciaGestor extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'alerta_inadimplencia_gestor';
    }

    public function nome(): string
    {
        return 'Alerta de inadimplência (gestão)';
    }

    public function descricao(): string
    {
        return 'Avisa a gestão quando o total em atraso passa do limite definido.';
    }

    public function categoria(): string
    {
        return 'interno';
    }

    public function moduloRequerido(): ?string
    {
        return 'financeiro';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_GESTOR];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_GESTOR];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'total_atraso' => 'Total em atraso',
            'quantidade' => 'Quantidade de parcelas em atraso',
        ];
    }

    public function camposComuns(): array
    {
        return [
            'intervalo_repeticao' => 'Repetir o alerta a cada (dias)',
            'horario_envio' => 'Horário de envio',
        ];
    }

    public function parametros(): array
    {
        return [
            ['chave' => 'valor_minimo', 'rotulo' => 'Avisar quando o total em atraso passar de (R$)', 'tipo' => 'decimal', 'padrao' => 1000, 'min' => 0],
        ];
    }

    public function templatePadrao(): string
    {
        return 'Atenção, {nome}: há {quantidade} parcelas em atraso, somando {total_atraso}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Ana (secretaria)', 'total_atraso' => 'R$ 3.450,00', 'quantidade' => '12'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $hoje = Carbon::today()->toDateString();

        $atrasadas = Conta::query()
            ->whereIn('tipo', ['receita', 'receber'])
            ->where(fn ($q) => $q->where('status', 'vencido')
                ->orWhere(fn ($q) => $q->whereIn('status', ['pendente', 'pago_parcialmente'])->whereDate('data_vencimento', '<', $hoje)))
            ->withSum('pagamentos', 'valor_pago')
            ->get();

        $total = $atrasadas->sum(fn ($conta) => (float) $conta->valor - (float) $conta->pagamentos_sum_valor_pago);
        if ($atrasadas->isEmpty() || $total < (float) $this->parametro($config, 'valor_minimo')) {
            return;
        }

        $instituicao = Instituicao::find(InstituicaoContext::id());
        if (! $instituicao) {
            return;
        }

        yield new Envio(Instituicao::class, (int) $instituicao->id, $this->destinatarios->gestores(), [
            'total_atraso' => self::moeda($total),
            'quantidade' => (string) $atrasadas->count(),
        ]);
    }
}
