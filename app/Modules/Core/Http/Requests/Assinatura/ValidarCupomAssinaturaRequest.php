<?php

namespace App\Modules\Core\Http\Requests\Assinatura;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ValidarCupomAssinaturaRequest',
    required: ['codigo', 'id_plano_assinatura'],
    properties: [
        new OA\Property(property: 'codigo', type: 'string', example: 'BEMVINDO10'),
        new OA\Property(property: 'id_plano_assinatura', type: 'integer', example: 2),
    ]
)]
class ValidarCupomAssinaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:64'],
            'id_plano_assinatura' => ['required', 'integer', 'exists:planos_assinatura,id'],
        ];
    }
}
