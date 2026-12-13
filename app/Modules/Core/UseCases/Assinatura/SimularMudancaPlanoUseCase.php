<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Services\BillingGatewayClient;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Simula a troca de plano de uma assinatura online ativa (sem efeitos colaterais).
 *
 * Regra: a troca vale na hora e a diferença entre os planos é proporcional aos dias restantes do ciclo:
 *   ajuste = (preço novo - preço atual) * dias_restantes / dias_do_ciclo
 * - ajuste >= R$ 5,00: cobrança avulsa "Ajuste de plano" com vencimento em next_due_date;
 * - ajuste entre R$ 0,01 e R$ 4,99: não é cobrado;
 * - crédito (ajuste negativo): vira dias a mais até a próxima cobrança
 *   (crédito / (preço novo / dias do ciclo diário aproximado)).
 */
class SimularMudancaPlanoUseCase
{
    /** Valor mínimo para gerar a cobrança avulsa do ajuste. */
    public const VALOR_MINIMO_AJUSTE = 5.0;

    public function __construct(
        private readonly BillingGatewayClient $gateway,
    ) {}

    /**
     * @return array{
     *     assinatura: AssinaturaCobranca,
     *     plano: PlanoAssinatura,
     *     tipo: string,
     *     preco_atual: float,
     *     preco_novo: float,
     *     dias_ciclo: int,
     *     dias_restantes: int,
     *     ajuste: float,
     *     valor_cobrado: float,
     *     dias_credito: int,
     *     vencimento_ajuste: string|null,
     *     proxima_cobranca: string
     * }
     */
    public function execute(Instituicao $instituicao, int $idPlano): array
    {
        if (! $this->gateway->isAvailable()) {
            throw ValidationException::withMessages([
                'billing' => ['Troca de plano online indisponível no momento.'],
            ]);
        }

        $assinatura = AssinaturaCobranca::query()
            ->with('plano')
            ->where('id_instituicao', $instituicao->id)
            ->where('status', AssinaturaCobranca::STATUS_ACTIVE)
            ->latest('id')
            ->first();

        if ($assinatura === null || $assinatura->next_due_date === null || ! $assinatura->next_due_date->isFuture()) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['A troca de plano só está disponível para assinatura online ativa e em dia.'],
            ]);
        }

        if ($assinatura->cancelamentoAgendado()) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Sua assinatura foi cancelada; não é possível trocar de plano até o fim do período.'],
            ]);
        }

        $plano = PlanoAssinatura::query()
            ->whereKey($idPlano)
            ->where('ativo', true)
            ->first();

        if ($plano === null) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Plano inválido ou indisponível.'],
            ]);
        }

        if ($plano->id === $assinatura->id_plano_assinatura) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Este já é o plano atual da escola.'],
            ]);
        }

        $cycle = $assinatura->cycle ?: AssinaturaCobranca::CYCLE_MONTHLY;

        // Override da escola (ou preço de tabela) no mesmo ciclo: o desconto de cupom não se transfere.
        $precoAtual = (float) ($assinatura->valor_original ?? $assinatura->amount);
        $precoNovo = $instituicao->precoEfetivo($plano, $cycle);

        if ($precoNovo === null) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['O plano selecionado não possui preço para o ciclo atual da assinatura.'],
            ]);
        }

        $fimPeriodo = Carbon::parse($assinatura->next_due_date->toDateString())->startOfDay();
        $inicioPeriodo = $cycle === AssinaturaCobranca::CYCLE_YEARLY
            ? $fimPeriodo->copy()->subYearNoOverflow()
            : $fimPeriodo->copy()->subMonthNoOverflow();
        $hoje = now()->startOfDay();
        $diasDiario = $cycle === AssinaturaCobranca::CYCLE_YEARLY ? 365 : 30;

        $diasCiclo = max(1, (int) round($inicioPeriodo->diffInDays($fimPeriodo)));
        $diasRestantes = (int) round($hoje->diffInDays($fimPeriodo, false));
        $diasRestantes = max(0, min($diasCiclo, $diasRestantes));

        $ajuste = round(($precoNovo - $precoAtual) * $diasRestantes / $diasCiclo, 2);

        $valorCobrado = 0.0;
        $diasCredito = 0;

        if ($ajuste >= self::VALOR_MINIMO_AJUSTE) {
            $valorCobrado = $ajuste;
        } elseif ($ajuste < 0 && $precoNovo > 0) {
            $diasCredito = (int) floor(abs($ajuste) / ($precoNovo / $diasDiario));
        }

        $proximaCobranca = $fimPeriodo->copy()->addDays($diasCredito);

        return [
            'assinatura' => $assinatura,
            'plano' => $plano,
            'cycle' => $cycle,
            'tipo' => $precoNovo >= $precoAtual ? 'upgrade' : 'downgrade',
            'preco_atual' => $precoAtual,
            'preco_novo' => $precoNovo,
            'dias_ciclo' => $diasCiclo,
            'dias_restantes' => $diasRestantes,
            'ajuste' => $ajuste,
            'valor_cobrado' => $valorCobrado,
            'dias_credito' => $diasCredito,
            'vencimento_ajuste' => $valorCobrado > 0 ? $fimPeriodo->toDateString() : null,
            'proxima_cobranca' => $proximaCobranca->toDateString(),
        ];
    }
}
