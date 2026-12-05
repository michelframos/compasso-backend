<?php

namespace App\Modules\Core\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PublicContatoRequest',
    required: ['nome', 'email', 'mensagem'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Maria Silva'),
        new OA\Property(property: 'email', type: 'string', format: 'email'),
        new OA\Property(property: 'telefone', type: 'string', nullable: true),
        new OA\Property(property: 'escola', type: 'string', nullable: true),
        new OA\Property(property: 'mensagem', type: 'string'),
        new OA\Property(property: 'website', type: 'string', nullable: true, description: 'Honeypot — deve ficar vazio'),
    ]
)]
class PublicContatoRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'escola' => ['nullable', 'string', 'max:255'],
            'mensagem' => ['required', 'string', 'min:10', 'max:4000'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
