<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\BillingGatewayClient;
use App\Modules\Core\Services\BillingPayloadBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Troca o plano de uma assinatura online ativa.
 *
 * O gateway não altera o valor de uma assinatura existente, então:
 *  1. cria a nova assinatura (preço novo, primeira cobrança em next_due_date + dias de crédito);
 *  2. cria o pagamento avulso do ajuste (quando >= R$ 5,00), vencendo em next_due_date;
 *  3. cancela a assinatura antiga;
 *  4. atualiza local: assinatura antiga canceled, nova active e plano da escola trocado na hora.
 * Falhas em qualquer etapa desfazem (best-effort) o que já foi criado no gateway.
 */
class MudarPlanoAssinaturaUseCase
{
    public function __construct(
        private readonly SimularMudancaPlanoUseCase $simular,
        private readonly BillingGatewayClient $gateway,
        private readonly BillingPayloadBuilder $payloads,
    ) {}

    public function execute(User $user, Instituicao $instituicao, int $idPlano): AssinaturaCobranca
    {
        $simulacao = $this->simular->execute($instituicao, $idPlano);

        /** @var AssinaturaCobranca $atual */
        $atual = $simulacao['assinatura'];
        $plano = $simulacao['plano'];

        $customer = $this->payloads->customer($instituicao, $user);

        $faltantes = array_diff_key(['name' => 1, 'email' => 1, 'cpf_cnpj' => 1], $customer);

        if ($faltantes !== []) {
            throw ValidationException::withMessages([
                'billing' => ['Complete o cadastro da escola (CNPJ, razão social/nome fantasia e e-mail) antes de trocar de plano.'],
            ]);
        }

        $subscriberId = BillingPayloadBuilder::subscriberId($instituicao);

        $novaSubscriptionUuid = null;
        $ajusteUuid = null;

        try {
            $cycle = $simulacao['cycle'] ?? ($atual->cycle ?: AssinaturaCobranca::CYCLE_MONTHLY);

            $remota = $this->gateway->createSubscription([
                'subscriber_id' => $subscriberId,
                'customer_id' => $subscriberId,
                'amount' => $simulacao['preco_novo'],
                'method' => $atual->method,
                'cycle' => $cycle,
                'next_due_date' => $simulacao['proxima_cobranca'],
                'description' => 'Assinatura Compasso - plano '.$plano->nome,
                'retain_on_platform' => true,
                'customer' => $customer,
            ]);

            $novaSubscriptionUuid = $remota['id'] ?? $remota['uuid'] ?? null;

            if ($simulacao['valor_cobrado'] > 0) {
                $pagamento = $this->gateway->createPayment([
                    'subscriber_id' => $subscriberId,
                    'customer_id' => $subscriberId,
                    'amount' => $simulacao['valor_cobrado'],
                    'method' => $atual->method,
                    'due_date' => $simulacao['vencimento_ajuste'],
                    'description' => 'Ajuste de plano Compasso - '.$atual->plano?->nome.' para '.$plano->nome,
                    'retain_on_platform' => true,
                    'customer' => $customer,
                ]);

                $ajusteUuid = $pagamento['id'] ?? $pagamento['uuid'] ?? null;
            }

            if (filled($atual->gateway_subscription_uuid)) {
                $this->gateway->cancelSubscription($atual->gateway_subscription_uuid);
            }

            return DB::transaction(function () use ($atual, $instituicao, $plano, $simulacao, $remota, $customer, $novaSubscriptionUuid, $ajusteUuid, $cycle): AssinaturaCobranca {
                $atual->forceFill([
                    'status' => AssinaturaCobranca::STATUS_CANCELED,
                    'invoice_url' => null,
                ])->save();

                $nova = AssinaturaCobranca::query()->create([
                    'id_instituicao' => $instituicao->id,
                    'id_plano_assinatura' => $plano->id,
                    'gateway_subscription_uuid' => $novaSubscriptionUuid,
                    'method' => $atual->method,
                    'cycle' => $cycle,
                    'amount' => $simulacao['preco_novo'],
                    'status' => AssinaturaCobranca::STATUS_ACTIVE,
                    'next_due_date' => $remota['next_due_date'] ?? $simulacao['proxima_cobranca'],
                    'customer_email' => $customer['email'],
                    'ajuste_valor' => $ajusteUuid !== null ? $simulacao['valor_cobrado'] : null,
                    'ajuste_dias_credito' => $simulacao['dias_credito'] > 0 ? $simulacao['dias_credito'] : null,
                    'gateway_ajuste_payment_uuid' => $ajusteUuid,
                    'ajuste_status' => $ajusteUuid !== null ? AssinaturaCobranca::AJUSTE_PENDING : null,
                ]);

                // O observer de Instituicao invalida o cache de entitlements.
                $instituicao->forceFill(['id_plano_assinatura' => $plano->id])->save();

                return $nova->load('plano');
            });
        } catch (Throwable $e) {
            $this->desfazer($novaSubscriptionUuid, $ajusteUuid);

            throw $e;
        }
    }

    private function desfazer(?string $subscriptionUuid, ?string $ajusteUuid): void
    {
        foreach ([
            [$ajusteUuid, fn (string $uuid) => $this->gateway->cancelPayment($uuid)],
            [$subscriptionUuid, fn (string $uuid) => $this->gateway->cancelSubscription($uuid)],
        ] as [$uuid, $acao]) {
            if (blank($uuid)) {
                continue;
            }

            try {
                $acao($uuid);
            } catch (Throwable $e) {
                Log::warning('Falha ao desfazer item no gateway após erro na troca de plano.', [
                    'uuid' => $uuid,
                    'erro' => $e->getMessage(),
                ]);
            }
        }
    }
}
