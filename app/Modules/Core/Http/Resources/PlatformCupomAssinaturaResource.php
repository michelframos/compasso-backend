<?php

namespace App\Modules\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformCupomAssinaturaResource',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'codigo', type: 'string'),
        new OA\Property(property: 'tipo', type: 'string', enum: ['percentual', 'valor']),
        new OA\Property(property: 'valor', type: 'number'),
        new OA\Property(property: 'inicia_em', type: 'string', format: 'date'),
        new OA\Property(property: 'expira_em', type: 'string', format: 'date'),
        new OA\Property(property: 'max_usos', type: 'integer', nullable: true),
        new OA\Property(property: 'duracao_meses', type: 'integer', nullable: true),
        new OA\Property(property: 'ativo', type: 'boolean'),
        new OA\Property(property: 'usos_count', type: 'integer'),
        new OA\Property(property: 'situacao', type: 'string', enum: ['inativo', 'agendado', 'expirado', 'esgotado', 'vigente']),
    ]
)]
class PlatformCupomAssinaturaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $usos = $this->usos_count ?? $this->usos()->count();

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'tipo' => $this->tipo,
            'valor' => (float) $this->valor,
            'inicia_em' => $this->inicia_em?->toDateString(),
            'expira_em' => $this->expira_em?->toDateString(),
            'max_usos' => $this->max_usos,
            'duracao_meses' => $this->duracao_meses,
            'ativo' => (bool) $this->ativo,
            'usos_count' => (int) $usos,
            'situacao' => $this->situacao(usos: (int) $usos),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
