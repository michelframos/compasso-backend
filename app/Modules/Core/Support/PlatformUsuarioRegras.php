<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\PlatformPerfil;
use App\Modules\Core\Models\User;

/**
 * Regras de proteção para usuários do painel da plataforma.
 */
class PlatformUsuarioRegras
{
    public static function query()
    {
        return User::query()->where('is_super_admin', true);
    }

    public static function ehAcessoTotalAtivo(User $usuario): bool
    {
        return $usuario->id_platform_perfil === null && $usuario->platform_ativo !== false;
    }

    /**
     * Impede que o último usuário com acesso total ativo seja removido, desativado ou rebaixado.
     */
    public static function garantirNaoSerUltimoAcessoTotal(User $alvo): void
    {
        if (! self::ehAcessoTotalAtivo($alvo)) {
            return;
        }

        $outros = self::query()
            ->whereKeyNot($alvo->getKey())
            ->whereNull('id_platform_perfil')
            ->where('platform_ativo', true)
            ->exists();

        if (! $outros) {
            abort(422, 'Não é possível alterar o último usuário com acesso total ao painel.');
        }
    }

    /**
     * Quem não tem acesso total só concede permissões que já possui (evita escalonamento de privilégio).
     *
     * @param  array<string, list<string>>  $matriz
     */
    public static function permissoesContidasEm(User $ator, array $matriz): bool
    {
        if ($ator->temAcessoTotalPlatform()) {
            return true;
        }

        $proprias = $ator->platformPerfil?->permissoesEfetivas() ?? [];

        foreach (PlatformPerfil::normalizar($matriz) as $tela => $permissoes) {
            if (array_diff($permissoes, $proprias[$tela] ?? []) !== []) {
                return false;
            }
        }

        return true;
    }

    public static function garantirPodeAtribuirPerfil(User $ator, ?int $perfilId): void
    {
        if ($ator->temAcessoTotalPlatform()) {
            return;
        }

        if ($perfilId === null) {
            abort(403, 'Apenas usuários com acesso total podem conceder acesso total ao painel.');
        }

        $perfil = PlatformPerfil::query()->findOrFail($perfilId);

        if (! self::permissoesContidasEm($ator, $perfil->permissoesEfetivas())) {
            abort(403, 'Você só pode atribuir perfis com permissões que você também possui.');
        }
    }

    public static function garantirPodeGerenciarAlvo(User $ator, User $alvo): void
    {
        if (! $ator->temAcessoTotalPlatform() && $alvo->id_platform_perfil === null) {
            abort(403, 'Apenas usuários com acesso total podem gerenciar um usuário com acesso total.');
        }
    }

    public static function garantirNaoSerOProprio(User $alvo, User $ator, string $mensagem): void
    {
        if ($alvo->is($ator)) {
            abort(422, $mensagem);
        }
    }
}
