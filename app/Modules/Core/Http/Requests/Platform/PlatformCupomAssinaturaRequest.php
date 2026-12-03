<?php

namespace App\Modules\Core\Http\Requests\Platform;

use App\Modules\Core\Models\CupomAssinatura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformCupomAssinaturaRequest',
    required: ['codigo', 'tipo', 'valor', 'inicia_em', 'expira_em'],
    properties: [
        new OA\Property(property: 'codigo', type: 'string', example: 'BEMVINDO10'),
        new OA\Property(property: 'tipo', type: 'string', enum: ['percentual', 'valor'], example: 'percentual'),
        new OA\Property(property: 'valor', type: 'number', format: 'float', example: 10),
        new OA\Property(property: 'inicia_em', type: 'string', format: 'date', example: '2026-12-01'),
        new OA\Property(property: 'expira_em', type: 'string', format: 'date', example: '2026-12-31'),
        new OA\Property(property: 'max_usos', type: 'integer', nullable: true, example: 50),
        new OA\Property(property: 'duracao_meses', type: 'integer', nullable: true, example: 3),
        new OA\Property(property: 'ativo', type: 'boolean', example: true),
    ]
)]
class PlatformCupomAssinaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => CupomAssinatura::normalizarCodigo($this->input('codigo'))]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $valorMax = $this->input('tipo') === CupomAssinatura::TIPO_PERCENTUAL ? ['max:100'] : ['max:99999999'];

        return [
            'codigo' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('cupons_assinatura', 'codigo')->ignore($this->route('cupom')),
            ],
            'tipo' => ['required', 'string', Rule::in(CupomAssinatura::TIPOS)],
            'valor' => ['required', 'numeric', 'gt:0', ...$valorMax],
            'inicia_em' => ['required', 'date_format:Y-m-d'],
            'expira_em' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicia_em'],
            'max_usos' => ['nullable', 'integer', 'min:1'],
            'duracao_meses' => ['nullable', 'integer', 'min:1', 'max:120'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.regex' => 'Use apenas letras, números, hífen ou sublinhado, sem espaços.',
            'codigo.unique' => 'Já existe um cupom com este nome.',
            'valor.max' => 'O percentual não pode ser maior que 100.',
            'valor.gt' => 'O valor deve ser maior que zero.',
            'expira_em.after_or_equal' => 'A expiração deve ser igual ou posterior ao início da vigência.',
        ];
    }
}
