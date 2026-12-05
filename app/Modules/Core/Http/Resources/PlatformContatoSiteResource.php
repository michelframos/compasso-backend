<?php

namespace App\Modules\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformContatoSiteResource',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'nome', type: 'string'),
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'telefone', type: 'string', nullable: true),
        new OA\Property(property: 'escola', type: 'string', nullable: true),
        new OA\Property(property: 'mensagem', type: 'string'),
        new OA\Property(property: 'status', type: 'string', enum: ['novo', 'lido', 'respondido']),
        new OA\Property(property: 'observacao_interna', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string'),
    ]
)]
class PlatformContatoSiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'escola' => $this->escola,
            'mensagem' => $this->mensagem,
            'status' => $this->status,
            'observacao_interna' => $this->observacao_interna,
            'ip' => $this->ip,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
