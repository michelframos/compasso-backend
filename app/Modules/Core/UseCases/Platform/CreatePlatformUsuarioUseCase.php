<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;

class CreatePlatformUsuarioUseCase
{
    /**
     * @param  array{nome: string, email: string, senha: string, id_platform_perfil?: ?int, platform_ativo?: bool}  $data
     */
    public function execute(array $data, User $ator): User
    {
        PlatformUsuarioRegras::garantirPodeAtribuirPerfil($ator, $data['id_platform_perfil'] ?? null);

        $usuario = new User;
        $usuario->forceFill([
            'nome' => $data['nome'],
            'email' => $data['email'],
            'senha' => $data['senha'],
            'role' => 'admin',
            'is_super_admin' => true,
            'id_platform_perfil' => $data['id_platform_perfil'] ?? null,
            'platform_ativo' => $data['platform_ativo'] ?? true,
            'deve_trocar_senha' => true,
            'email_verified_at' => now(),
        ])->save();

        return $usuario->load('platformPerfil');
    }
}
