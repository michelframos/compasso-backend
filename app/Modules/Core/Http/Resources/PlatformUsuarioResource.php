<?php

namespace App\Modules\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlatformUsuarioResource extends JsonResource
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
            'id_platform_perfil' => $this->id_platform_perfil,
            'perfil' => $this->platformPerfil === null ? null : [
                'id' => $this->platformPerfil->id,
                'nome' => $this->platformPerfil->nome,
            ],
            'acesso_total' => $this->id_platform_perfil === null,
            'platform_ativo' => $this->platform_ativo !== false,
            'deve_trocar_senha' => (bool) $this->deve_trocar_senha,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
