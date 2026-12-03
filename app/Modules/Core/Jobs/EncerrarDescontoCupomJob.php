<?php

namespace App\Modules\Core\Jobs;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Services\BillingGatewayClient;
use App\Modules\Core\UseCases\Assinatura\RestaurarPrecoAssinaturaCupomUseCase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cupons com duração (N meses): depois da última cobrança com desconto, recria a assinatura
 * no gateway com o preço cheio. Falhas são registradas e retentadas na próxima execução.
 */
class EncerrarDescontoCupomJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(BillingGatewayClient $gateway, RestaurarPrecoAssinaturaCupomUseCase $restaurar): void
    {
        if (! $gateway->isAvailable()) {
            return;
        }

        AssinaturaCobranca::query()
            ->with('plano')
            ->whereNotNull('id_cupom')
            ->whereNotNull('desconto_ate')
            ->whereNull('cancela_em')
            ->where('status', AssinaturaCobranca::STATUS_ACTIVE)
            // Pré-filtro: a elegibilidade exata (após a última cobrança com desconto) é checada no UseCase.
            ->whereDate('desconto_ate', '<=', now()->addMonthNoOverflow()->addDay()->toDateString())
            ->orderBy('id')
            ->each(function (AssinaturaCobranca $assinatura) use ($restaurar): void {
                try {
                    $restaurar->execute($assinatura);
                } catch (Throwable $e) {
                    Log::warning('Falha ao encerrar desconto de cupom da assinatura.', [
                        'id_assinatura_cobranca' => $assinatura->id,
                        'erro' => $e->getMessage(),
                    ]);
                }
            });
    }
}
