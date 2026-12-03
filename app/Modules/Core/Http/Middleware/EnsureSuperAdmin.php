<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isSuperAdmin()) {
            return response()->json(['message' => 'Acesso restrito à plataforma.'], 403);
        }

        if ($user->platform_ativo === false) {
            return response()->json(['message' => 'Seu acesso ao painel está desativado.'], 403);
        }

        return $next($request);
    }
}
