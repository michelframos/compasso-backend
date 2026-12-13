<?php

namespace App\Modules\Core\Http\Requests\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CheckoutAssinaturaRequest',
    required: ['id_plano_assinatura', 'method', 'cycle'],
    properties: [
        new OA\Property(property: 'id_plano_assinatura', type: 'integer', example: 2),
        new OA\Property(property: 'method', type: 'string', enum: ['pix', 'credit_card', 'boleto'], example: 'pix'),
        new OA\Property(property: 'cycle', type: 'string', enum: ['MONTHLY', 'YEARLY'], example: 'MONTHLY'),
        new OA\Property(property: 'cupom', type: 'string', nullable: true, example: 'BEMVINDO10'),
    ]
)]
class CheckoutAssinaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('cycle')) {
            $this->merge(['cycle' => AssinaturaCobranca::CYCLE_MONTHLY]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_plano_assinatura' => ['required', 'integer', 'exists:planos_assinatura,id'],
            'method' => ['required', 'string', Rule::in(AssinaturaCobranca::METODOS)],
            'cycle' => ['required', 'string', Rule::in(AssinaturaCobranca::CYCLES)],
            'cupom' => ['nullable', 'string', 'max:64'],
        ];
    }
}
