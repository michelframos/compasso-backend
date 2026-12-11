<?php

namespace App\Modules\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformFaqResource',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'pergunta', type: 'string'),
        new OA\Property(property: 'resposta', type: 'string'),
        new OA\Property(property: 'ordem', type: 'integer'),
        new OA\Property(property: 'ativo', type: 'boolean'),
    ]
)]
class PlatformFaqResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pergunta' => $this->pergunta,
            'resposta' => $this->resposta,
            'ordem' => $this->ordem,
            'ativo' => (bool) $this->ativo,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
