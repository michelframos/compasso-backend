<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;

class UpdatePlatformUsuarioUseCase
{
    /**
     * @param  array{nome: string, email: string, senha?: ?string, id_platform_perfil?: ?int, platform_ativo?: bool}  $data
     */
    public function execute(User $alvo, array $data, User $ator): User
    {
        $novoPerfil = array_key_exists('id_platform_perfil', $data)
            ? $data['id_platform_perfil']
            : $alvo->id_platform_perfil;
        $novoAtivo = array_key_exists('platform_ativo', $data)
            ? (bool) $data['platform_ativo']
            : $alvo->platform_ativo !== false;

        PlatformUsuarioRegras::garantirPodeGerenciarAlvo($ator, $alvo);

        if ($novoPerfil !== $alvo->id_platform_perfil) {
            PlatformUsuarioRegras::garantirPodeAtribuirPerfil($ator, $novoPerfil);
        }

        if (! $novoAtivo) {
            PlatformUsuarioRegras::garantirNaoSerOProprio($alvo, $ator, 'Você não pode desativar o seu próprio usuário.');
        }

        if ($novoPerfil !== null || ! $novoAtivo) {
            PlatformUsuarioRegras::garantirNaoSerUltimoAcessoTotal($alvo);
        }

        $alvo->forceFill([
            'nome' => $data['nome'],
            'email' => $data['email'],
            'id_platform_perfil' => $novoPerfil,
            'platform_ativo' => $novoAtivo,
        ]);

        if (filled($data['senha'] ?? null)) {
            $alvo->senha = $data['senha'];
            $alvo->deve_trocar_senha = true;
        }

        $alvo->save();

        if (! $novoAtivo || filled($data['senha'] ?? null)) {
            $alvo->tokens()->delete();
        }

        return $alvo->load('platformPerfil');
    }
}
