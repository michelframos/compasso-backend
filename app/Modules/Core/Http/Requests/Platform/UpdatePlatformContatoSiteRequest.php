<?php

namespace App\Modules\Core\Http\Requests\Platform;

use App\Modules\Core\Models\ContatoSite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UpdatePlatformContatoSiteRequest',
    properties: [
        new OA\Property(property: 'status', type: 'string', enum: ['novo', 'lido', 'respondido']),
        new OA\Property(property: 'observacao_interna', type: 'string', nullable: true),
    ]
)]
class UpdatePlatformContatoSiteRequest extends FormRequest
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
            'status' => ['sometimes', 'required', Rule::in(ContatoSite::STATUS)],
            'observacao_interna' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
