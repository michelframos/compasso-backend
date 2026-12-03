<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;

class AlterarStatusPlatformUsuarioUseCase
{
    public function execute(User $alvo, bool $ativo, User $ator): User
    {
        PlatformUsuarioRegras::garantirPodeGerenciarAlvo($ator, $alvo);

        if (! $ativo) {
            PlatformUsuarioRegras::garantirNaoSerOProprio($alvo, $ator, 'Você não pode desativar o seu próprio usuário.');
            PlatformUsuarioRegras::garantirNaoSerUltimoAcessoTotal($alvo);
        }

        $alvo->forceFill(['platform_ativo' => $ativo])->save();

        if (! $ativo) {
            $alvo->tokens()->delete();
        }

        return $alvo->load('platformPerfil');
    }
}
