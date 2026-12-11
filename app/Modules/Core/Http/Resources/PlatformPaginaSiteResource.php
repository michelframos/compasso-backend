<?php

namespace App\Modules\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformPaginaSiteResource',
    properties: [
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'titulo', type: 'string'),
        new OA\Property(property: 'conteudo', type: 'string', nullable: true),
        new OA\Property(property: 'publicada', type: 'boolean'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ]
)]
class PlatformPaginaSiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'titulo' => $this->titulo,
            'conteudo' => $this->conteudo,
            'publicada' => $this->estaPublicada(),
            'updated_at' => $this->updated_at,
        ];
    }
}
