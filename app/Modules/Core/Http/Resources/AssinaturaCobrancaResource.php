<?php

namespace App\Modules\Core\Http\Resources;

use App\Modules\Core\Models\AssinaturaCobranca;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AssinaturaCobrancaResource',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'awaiting_payment', 'active', 'past_due', 'canceled', 'failed']),
        new OA\Property(property: 'method', type: 'string', enum: ['pix', 'credit_card', 'boleto']),
        new OA\Property(property: 'cycle', type: 'string', example: 'MONTHLY'),
        new OA\Property(property: 'amount', type: 'number', format: 'float'),
        new OA\Property(property: 'valor_original', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'valor_desconto', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'desconto_ate', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'invoice_url', type: 'string', nullable: true),
        new OA\Property(property: 'next_due_date', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'cancela_em', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'cancelamento_agendado', type: 'boolean'),
        new OA\Property(property: 'last_error', type: 'string', nullable: true),
    ]
)]
class AssinaturaCobrancaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_plano_assinatura' => $this->id_plano_assinatura,
            'status' => $this->status,
            'method' => $this->method,
            'cycle' => $this->cycle,
            'amount' => (float) $this->amount,
            'valor_original' => $this->valor_original !== null ? (float) $this->valor_original : null,
            'valor_desconto' => $this->valor_desconto !== null ? (float) $this->valor_desconto : null,
            'desconto_ate' => $this->desconto_ate?->toDateString(),
            'cupom' => $this->whenLoaded('cupom', fn () => $this->cupom === null ? null : [
                'codigo' => $this->cupom->codigo,
                'tipo' => $this->cupom->tipo,
                'valor' => (float) $this->cupom->valor,
                'duracao_meses' => $this->cupom->duracao_meses,
            ]),
            'invoice_url' => $this->invoice_url,
            'next_due_date' => $this->next_due_date?->toDateString(),
            'cancela_em' => $this->cancela_em?->toDateString(),
            'cancelamento_agendado' => $this->cancelamentoAgendado(),
            'ajuste' => $this->gateway_ajuste_payment_uuid === null && $this->ajuste_dias_credito === null
                ? null
                : [
                    'valor' => $this->ajuste_valor !== null ? (float) $this->ajuste_valor : null,
                    'dias_credito' => $this->ajuste_dias_credito,
                    'status' => $this->ajuste_status,
                ],
            'customer_email' => $this->customer_email,
            'last_error' => $this->last_error,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'plano' => $this->whenLoaded('plano', fn () => [
                'id' => $this->plano->id,
                'slug' => $this->plano->slug,
                'nome' => $this->plano->nome,
                'preco' => $this->plano->precoParaCiclo($this->cycle ?: AssinaturaCobranca::CYCLE_MONTHLY)
                    ?? (float) $this->plano->preco_mensal,
                'preco_mensal' => (float) $this->plano->preco_mensal,
                'preco_anual' => $this->plano->preco_anual !== null ? (float) $this->plano->preco_anual : null,
                'limite_alunos' => $this->plano->limite_alunos,
            ]),
        ];
    }
}
