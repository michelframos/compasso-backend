<?php

namespace App\Modules\Core\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UpdatePlatformPaginaSiteRequest',
    properties: [
        new OA\Property(property: 'titulo', type: 'string', example: 'Termos de uso'),
        new OA\Property(property: 'conteudo', type: 'string', nullable: true, description: 'HTML (sanitizado no servidor). Vazio despublica a página.'),
    ]
)]
class UpdatePlatformPaginaSiteRequest extends FormRequest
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
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'conteudo' => ['sometimes', 'nullable', 'string', 'max:200000'],
        ];
    }
}
