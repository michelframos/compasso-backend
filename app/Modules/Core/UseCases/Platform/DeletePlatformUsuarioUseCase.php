<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;

class DeletePlatformUsuarioUseCase
{
    public function execute(User $alvo, User $ator): void
    {
        PlatformUsuarioRegras::garantirPodeGerenciarAlvo($ator, $alvo);
        PlatformUsuarioRegras::garantirNaoSerOProprio($alvo, $ator, 'Você não pode excluir o seu próprio usuário.');
        PlatformUsuarioRegras::garantirNaoSerUltimoAcessoTotal($alvo);

        $alvo->tokens()->delete();
        $alvo->delete();
    }
}
