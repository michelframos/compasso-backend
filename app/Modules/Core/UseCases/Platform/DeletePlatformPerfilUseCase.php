<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\PlatformPerfil;

class DeletePlatformPerfilUseCase
{
    public function execute(PlatformPerfil $perfil): void
    {
        if ($perfil->usuarios()->exists()) {
            abort(409, 'Este perfil está em uso por usuários do painel. Remova o perfil deles antes de excluir.');
        }

        $perfil->delete();
    }
}
