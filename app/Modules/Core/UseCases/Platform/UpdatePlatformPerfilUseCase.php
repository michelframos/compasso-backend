<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\PlatformPerfil;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;

class UpdatePlatformPerfilUseCase
{
    /**
     * @param  array{nome: string, descricao: ?string, permissoes: array<string, list<string>>}  $data
     */
    public function execute(PlatformPerfil $perfil, array $data, User $ator): PlatformPerfil
    {
        if (
            ! PlatformUsuarioRegras::permissoesContidasEm($ator, $perfil->permissoesEfetivas())
            || ! PlatformUsuarioRegras::permissoesContidasEm($ator, $data['permissoes'])
        ) {
            abort(403, 'Você só pode gerenciar perfis com permissões que você também possui.');
        }

        $perfil->update($data);

        return $perfil->loadCount('usuarios');
    }
}
