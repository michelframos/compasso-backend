<?php

namespace App\Modules\Core\Jobs;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Encerra assinaturas canceladas com acesso mantido até o fim do período pago:
 * quando cancela_em chega, a assinatura vira canceled e a escola perde o acesso.
 */
class EncerrarAssinaturasCanceladasJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        AssinaturaCobranca::query()
            ->whereNotNull('cancela_em')
            ->whereDate('cancela_em', '<=', now()->toDateString())
            ->whereIn('status', AssinaturaCobranca::STATUS_VIGENTES)
            ->orderBy('id')
            ->each(function (AssinaturaCobranca $assinatura): void {
                DB::transaction(function () use ($assinatura): void {
                    $assinatura->forceFill(['status' => AssinaturaCobranca::STATUS_CANCELED])->save();

                    $instituicao = Instituicao::query()->find($assinatura->id_instituicao);

                    if (
                        $instituicao !== null
                        && $instituicao->id_plano_assinatura === $assinatura->id_plano_assinatura
                        && in_array($instituicao->assinatura_status, [
                            Instituicao::ASSINATURA_ACTIVE,
                            Instituicao::ASSINATURA_PAST_DUE,
                        ], true)
                    ) {
                        $instituicao->forceFill(['assinatura_status' => Instituicao::ASSINATURA_CANCELED])->save();
                    }
                });
            });
    }
}
