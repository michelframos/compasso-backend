<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Models\PersonalAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sessão de regularização de assinatura: o token com a ability
 * `assinatura:regularizar` (emitido no login de escola bloqueada) só pode
 * acessar os endpoints da tela de assinatura. Todo o resto retorna 403.
 *
 * Roda antes do `auth:sanctum` (grupo `api`), por isso resolve o token
 * diretamente pelo header para decidir.
 */
class RestringirTokenRegularizacao
{
    /**
     * @var list<array{0: string, 1: string}> [método, padrão de caminho]
     */
    private const PERMITIDAS = [
        ['GET', 'api/assinatura/atual'],
        ['GET', 'api/assinatura/pagamentos'],
        ['GET', 'api/assinatura/planos'],
        ['GET', 'api/assinatura/solicitacao'],
        ['POST', 'api/assinatura/solicitar'],
        ['POST', 'api/assinatura/checkout'],
        ['GET', 'api/assinatura/checkout/*'],
        ['POST', 'api/assinatura/regularizar/upgrade'],
        ['POST', 'api/logout'],
        ['PUT', 'api/me/senha'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*')) {
            return $next($request);
        }

        $plain = $request->bearerToken();

        if (! is_string($plain) || $plain === '') {
            return $next($request);
        }

        $token = PersonalAccessToken::findToken($plain);

        if ($token === null || $token->can('*') || ! $token->can('assinatura:regularizar')) {
            return $next($request);
        }

        foreach (self::PERMITIDAS as [$metodo, $padrao]) {
            if ($request->method() === $metodo && $request->is($padrao)) {
                return $next($request);
            }
        }

        return response()->json([
            'message' => 'Sessão restrita à regularização da assinatura.',
            'code' => 'token_restrito',
        ], 403);
    }
}
