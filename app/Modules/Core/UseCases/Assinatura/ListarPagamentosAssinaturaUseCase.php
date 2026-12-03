<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Exceptions\BillingGatewayException;
use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Services\BillingGatewayClient;
use Illuminate\Support\Facades\Log;

/**
 * Histórico de cobranças da assinatura SaaS da escola.
 *
 * Lê os pagamentos da(s) assinatura(s) no Centralizador (GET /subscriptions/{uuid}?sync=1,
 * campo `payments`) e inclui o pagamento avulso de ajuste de troca de plano.
 * Retorna uma lista ordenada por vencimento (mais recente primeiro), sem persistir nada.
 */
class ListarPagamentosAssinaturaUseCase
{
    public function __construct(
        private readonly BillingGatewayClient $gateway,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function execute(Instituicao $instituicao): array
    {
        if (! $this->gateway->isAvailable()) {
            return [];
        }

        $assinaturas = AssinaturaCobranca::query()
            ->where('id_instituicao', $instituicao->id)
            ->whereNotNull('gateway_subscription_uuid')
            ->where('gateway_subscription_uuid', '!=', '')
            ->orderByDesc('id')
            ->get();

        $pagamentos = [];

        foreach ($assinaturas as $assinatura) {
            $remota = $this->gateway->getSubscription((string) $assinatura->gateway_subscription_uuid, sync: true);

            foreach (is_array($remota['payments'] ?? null) ? $remota['payments'] : [] as $payment) {
                if (! is_array($payment)) {
                    continue;
                }

                $pagamentos[] = $this->normalizar($payment, 'mensalidade', null);
            }

            $ajuste = $this->pagamentoAjuste($assinatura);

            if ($ajuste !== null) {
                $pagamentos[] = $ajuste;
            }
        }

        $vistos = [];
        $unicos = [];
        foreach ($pagamentos as $pagamento) {
            $id = (string) ($pagamento['id'] ?? '');

            if ($id !== '' && isset($vistos[$id])) {
                continue;
            }

            if ($id !== '') {
                $vistos[$id] = true;
            }

            $unicos[] = $pagamento;
        }

        return collect($unicos)
            ->sortByDesc(fn (array $p): string => (string) ($p['vencimento'] ?? ''))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payment
     * @return array<string, mixed>
     */
    private function normalizar(array $payment, string $tipo, ?string $descricao): array
    {
        $status = (string) ($payment['status'] ?? 'pending');

        return [
            'id' => $payment['id'] ?? null,
            'tipo' => $tipo,
            'descricao' => $descricao ?? ($payment['description'] ?? null),
            'status' => $status,
            'valor' => isset($payment['amount']) ? (float) $payment['amount'] : null,
            'vencimento' => $payment['due_date'] ?? null,
            'pago_em' => $status === 'paid'
                ? ($payment['processed_at'] ?? $payment['updated_at'] ?? null)
                : null,
            'method' => $payment['method'] ?? null,
            'invoice_url' => $payment['invoice_url'] ?? $payment['bank_slip_url'] ?? null,
        ];
    }

    /**
     * Pagamento avulso do ajuste de troca de plano (cobrado junto da próxima mensalidade).
     *
     * @return array<string, mixed>|null
     */
    private function pagamentoAjuste(AssinaturaCobranca $assinatura): ?array
    {
        if (blank($assinatura->gateway_ajuste_payment_uuid)) {
            return null;
        }

        try {
            $remoto = $this->gateway->getPayment((string) $assinatura->gateway_ajuste_payment_uuid, sync: true);
        } catch (BillingGatewayException $e) {
            Log::warning('Falha ao listar ajuste de plano no histórico da assinatura.', [
                'id_assinatura_cobranca' => $assinatura->id,
                'erro' => $e->getMessage(),
            ]);

            return null;
        }

        $normalizado = $this->normalizar($remoto, 'ajuste', 'Ajuste de troca de plano');

        if ($normalizado['valor'] === null && $assinatura->ajuste_valor !== null) {
            $normalizado['valor'] = (float) $assinatura->ajuste_valor;
        }

        return $normalizado;
    }
}
