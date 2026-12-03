<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Services\BillingGatewayClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancela a assinatura online vigente/aberta da escola (gateway + status local).
 * A subconta não é removida.
 *
 * Assinatura vigente e paga (active): cancela no gateway, mas mantém o acesso até o fim
 * do período pago (next_due_date), registrado em cancela_em. O job EncerrarAssinaturasCanceladasJob
 * rebaixa a escola depois dessa data. Demais casos (atraso/aguardando pagamento): cancelamento imediato.
 */
class CancelarAssinaturaOnlineUseCase
{
    public function __construct(
        private readonly BillingGatewayClient $gateway,
    ) {}

    public function execute(Instituicao $instituicao): AssinaturaCobranca
    {
        $assinatura = AssinaturaCobranca::query()
            ->where('id_instituicao', $instituicao->id)
            ->naoFinais()
            ->latest('id')
            ->first();

        if ($assinatura === null) {
            throw ValidationException::withMessages([
                'assinatura' => ['Nenhuma assinatura online ativa para cancelar.'],
            ]);
        }

        if ($assinatura->cancelamentoAgendado()) {
            throw ValidationException::withMessages([
                'assinatura' => ['Esta assinatura já foi cancelada e permanece ativa até '.$assinatura->cancela_em->format('d/m/Y').'.'],
            ]);
        }

        if (filled($assinatura->gateway_subscription_uuid)) {
            $this->gateway->cancelSubscription($assinatura->gateway_subscription_uuid);
        }

        $periodoPagoAte = $this->periodoPagoAte($assinatura);

        if ($periodoPagoAte !== null) {
            $this->cancelarAjustePendente($assinatura);

            $assinatura->forceFill([
                'cancela_em' => $periodoPagoAte->toDateString(),
                'invoice_url' => null,
            ])->save();

            return $assinatura->refresh()->load('plano');
        }

        $estavaVigente = $assinatura->isVigente();

        return DB::transaction(function () use ($assinatura, $instituicao, $estavaVigente): AssinaturaCobranca {
            $assinatura->forceFill([
                'status' => AssinaturaCobranca::STATUS_CANCELED,
                'invoice_url' => null,
            ])->save();

            // Só rebaixa a escola se esta assinatura online já estava vigente (pago).
            if ($estavaVigente) {
                $instituicao->forceFill(['assinatura_status' => Instituicao::ASSINATURA_CANCELED])->save();
            }

            return $assinatura->refresh()->load('plano');
        });
    }

    /**
     * Fim do período já pago, ou null quando não há período a preservar.
     */
    private function periodoPagoAte(AssinaturaCobranca $assinatura): ?\Illuminate\Support\Carbon
    {
        if ($assinatura->status !== AssinaturaCobranca::STATUS_ACTIVE) {
            return null;
        }

        if ($assinatura->next_due_date === null || ! $assinatura->next_due_date->isFuture()) {
            return null;
        }

        return $assinatura->next_due_date;
    }

    private function cancelarAjustePendente(AssinaturaCobranca $assinatura): void
    {
        if (
            blank($assinatura->gateway_ajuste_payment_uuid)
            || ! in_array($assinatura->ajuste_status, [AssinaturaCobranca::AJUSTE_PENDING, AssinaturaCobranca::AJUSTE_OVERDUE], true)
        ) {
            return;
        }

        $this->gateway->cancelPayment($assinatura->gateway_ajuste_payment_uuid);

        $assinatura->forceFill(['ajuste_status' => AssinaturaCobranca::AJUSTE_CANCELED])->save();
    }
}
