<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Models\PlatformPerfil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige permissão do perfil do usuário do painel em uma tela.
 *
 * Uso: platform.permissao:{tela}[,{permissao}]
 * Sem a permissão explícita, ela é derivada do método HTTP
 * (GET = visualizar, POST = criar, PUT/PATCH = editar, DELETE = excluir).
 */
class EnsurePlatformPermissao
{
    public function handle(Request $request, Closure $next, string $tela, ?string $permissao = null): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isSuperAdmin()) {
            return response()->json(['message' => 'Acesso restrito à plataforma.'], 403);
        }

        $permissao ??= $this->permissaoPorMetodo($request->method());

        if (! $user->podePlatform($tela, $permissao)) {
            return response()->json([
                'message' => 'Você não tem permissão para realizar esta ação.',
                'code' => 'sem_permissao_platform',
            ], 403);
        }

        return $next($request);
    }

    private function permissaoPorMetodo(string $metodo): string
    {
        return match (strtoupper($metodo)) {
            'POST' => PlatformPerfil::PERMISSAO_CRIAR,
            'PUT', 'PATCH' => PlatformPerfil::PERMISSAO_EDITAR,
            'DELETE' => PlatformPerfil::PERMISSAO_EXCLUIR,
            default => PlatformPerfil::PERMISSAO_VISUALIZAR,
        };
    }
}
