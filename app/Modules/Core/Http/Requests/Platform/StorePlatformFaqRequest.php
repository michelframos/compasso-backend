<?php

namespace App\Modules\Core\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StorePlatformFaqRequest',
    required: ['pergunta', 'resposta'],
    properties: [
        new OA\Property(property: 'pergunta', type: 'string', example: 'Preciso de cartão de crédito para testar?'),
        new OA\Property(property: 'resposta', type: 'string'),
        new OA\Property(property: 'ordem', type: 'integer', example: 0),
        new OA\Property(property: 'ativo', type: 'boolean', example: true),
    ]
)]
class StorePlatformFaqRequest extends FormRequest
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
            'pergunta' => ['required', 'string', 'max:255'],
            'resposta' => ['required', 'string', 'max:5000'],
            'ordem' => ['nullable', 'integer', 'min:0'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
