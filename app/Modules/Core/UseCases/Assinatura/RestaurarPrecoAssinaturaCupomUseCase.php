<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Services\BillingGatewayClient;
use App\Modules\Core\Services\BillingPayloadBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Encerra o desconto de um cupom com duração (N meses) e volta ao preço cheio.
 *
 * O gateway não altera o valor de uma assinatura existente, então (como na troca de plano):
 *  1. cria nova assinatura com o preço original, primeira cobrança em desconto_ate;
 *  2. cancela a assinatura antiga (e suas cobranças futuras ainda abertas);
 *  3. grava a nova assinatura como ativa e encerra a antiga localmente.
 *
 * Só roda depois que a última cobrança com desconto venceu e foi paga. Falhas desfazem
 * (best-effort) a assinatura criada no gateway.
 */
class RestaurarPrecoAssinaturaCupomUseCase
{
    public function __construct(
        private readonly BillingGatewayClient $gateway,
        private readonly BillingPayloadBuilder $payloads,
    ) {}

    /**
     * @return AssinaturaCobranca|null Nova assinatura a preço cheio, ou null quando ainda não é hora / não aplicável.
     */
    public function execute(AssinaturaCobranca $atual): ?AssinaturaCobranca
    {
        if (! $this->elegivel($atual)) {
            return null;
        }

        $instituicao = Instituicao::query()->find($atual->id_instituicao);

        if ($instituicao === null || blank($atual->gateway_subscription_uuid)) {
            return null;
        }

        $remota = $this->gateway->getSubscription($atual->gateway_subscription_uuid, sync: true);

        if ($this->temCobrancaComDescontoEmAberto($remota, $this->ultimaCobrancaComDesconto($atual))) {
            return null;
        }

        $customer = $this->payloads->customer($instituicao);

        if (array_diff_key(['name' => 1, 'email' => 1, 'cpf_cnpj' => 1], $customer) !== []) {
            Log::warning('Cadastro da escola incompleto; desconto do cupom não pôde ser encerrado.', [
                'id_assinatura_cobranca' => $atual->id,
            ]);

            return null;
        }

        $cycle = $atual->cycle ?: AssinaturaCobranca::CYCLE_MONTHLY;
        $precoCheio = (float) (
            $atual->valor_original
            ?? $instituicao->precoEfetivo($atual->plano, $cycle)
            ?? $atual->plano?->precoParaCiclo($cycle)
            ?? $atual->amount
        );
        $hoje = now()->startOfDay();
        $proximaCobranca = $atual->desconto_ate->copy()->startOfDay()->max($hoje);
        $subscriberId = BillingPayloadBuilder::subscriberId($instituicao);
        $novaUuid = null;

        try {
            $nova = $this->gateway->createSubscription([
                'subscriber_id' => $subscriberId,
                'customer_id' => $subscriberId,
                'amount' => $precoCheio,
                'method' => $atual->method,
                'cycle' => $cycle,
                'next_due_date' => $proximaCobranca->toDateString(),
                'description' => 'Assinatura Compasso - plano '.$atual->plano?->nome,
                'retain_on_platform' => true,
                'customer' => $customer,
            ]);

            $novaUuid = $nova['id'] ?? $nova['uuid'] ?? null;

            $this->gateway->cancelSubscription($atual->gateway_subscription_uuid);

            return DB::transaction(function () use ($atual, $instituicao, $nova, $novaUuid, $precoCheio, $proximaCobranca, $customer, $cycle): AssinaturaCobranca {
                $atual->forceFill([
                    'status' => AssinaturaCobranca::STATUS_CANCELED,
                    'invoice_url' => null,
                ])->save();

                return AssinaturaCobranca::query()->create([
                    'id_instituicao' => $instituicao->id,
                    'id_plano_assinatura' => $atual->id_plano_assinatura,
                    'gateway_subscription_uuid' => $novaUuid,
                    'method' => $atual->method,
                    'cycle' => $cycle,
                    'amount' => $precoCheio,
                    'status' => AssinaturaCobranca::STATUS_ACTIVE,
                    'next_due_date' => $nova['next_due_date'] ?? $proximaCobranca->toDateString(),
                    'customer_email' => $customer['email'],
                ])->load('plano');
            });
        } catch (Throwable $e) {
            if (filled($novaUuid)) {
                try {
                    $this->gateway->cancelSubscription($novaUuid);
                } catch (Throwable $desfazer) {
                    Log::warning('Falha ao desfazer assinatura criada ao encerrar desconto de cupom.', [
                        'uuid' => $novaUuid,
                        'erro' => $desfazer->getMessage(),
                    ]);
                }
            }

            throw $e;
        }
    }

    /** Vigente e em dia, sem cancelamento agendado e já passada a última cobrança com desconto. */
    private function elegivel(AssinaturaCobranca $assinatura): bool
    {
        if (
            $assinatura->id_cupom === null
            || $assinatura->desconto_ate === null
            || $assinatura->status !== AssinaturaCobranca::STATUS_ACTIVE
            || $assinatura->cancela_em !== null
        ) {
            return false;
        }

        return now()->startOfDay()->gt($this->ultimaCobrancaComDesconto($assinatura));
    }

    private function ultimaCobrancaComDesconto(AssinaturaCobranca $assinatura): Carbon
    {
        return $assinatura->desconto_ate->copy()->startOfDay()->subMonthNoOverflow();
    }

    /**
     * @param  array<string, mixed>  $remota
     */
    private function temCobrancaComDescontoEmAberto(array $remota, Carbon $ultima): bool
    {
        return collect($remota['payments'] ?? [])
            ->filter(fn ($p) => is_array($p))
            ->contains(function (array $p) use ($ultima): bool {
                $vencimento = $p['due_date'] ?? null;

                return in_array($p['status'] ?? null, ['pending', 'overdue'], true)
                    && $vencimento !== null
                    && Carbon::parse($vencimento)->startOfDay()->lte($ultima);
            });
    }
}
