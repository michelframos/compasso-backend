<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\PlatformPerfil;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;

class CreatePlatformPerfilUseCase
{
    /**
     * @param  array{nome: string, descricao: ?string, permissoes: array<string, list<string>>}  $data
     */
    public function execute(array $data, User $ator): PlatformPerfil
    {
        if (! PlatformUsuarioRegras::permissoesContidasEm($ator, $data['permissoes'])) {
            abort(403, 'Você só pode conceder permissões que você também possui.');
        }

        return PlatformPerfil::query()->create($data)->loadCount('usuarios');
    }
}
