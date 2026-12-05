<?php

namespace App\Modules\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPaginaSiteResource extends JsonResource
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
            'atualizado_em' => $this->updated_at,
        ];
    }
}
