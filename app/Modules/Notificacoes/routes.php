<?php

use App\Modules\Notificacoes\Http\Controllers\ConfiguracaoNotificacaoController;
use App\Modules\Notificacoes\Http\Controllers\ConfiguracaoWhatsappController;
use App\Modules\Notificacoes\Http\Controllers\ContaNotificacaoController;
use App\Modules\Notificacoes\Http\Controllers\PlatformTiposNotificacaoController;
use Illuminate\Support\Facades\Route;

/*
| Rotas do módulo Notificações.
| Prefixadas com /api pelo NotificacoesServiceProvider.
| ResolveInstituicao é aplicado globalmente no grupo api (bootstrap).
*/

Route::middleware(['auth:sanctum', 'ensure.instituicao.membership'])->group(function () {
    Route::middleware('role:secretaria,admin')->group(function () {
        Route::get('whatsapp/config', [ConfiguracaoWhatsappController::class, 'show']);
        Route::post('whatsapp/connect', [ConfiguracaoWhatsappController::class, 'connect']);
        Route::put('whatsapp/reconnect', [ConfiguracaoWhatsappController::class, 'reconnect']);
        Route::delete('whatsapp/disconnect', [ConfiguracaoWhatsappController::class, 'disconnect']);

        Route::get('notificacoes/catalogo', [ConfiguracaoNotificacaoController::class, 'catalogo']);
        Route::get('notificacoes/configuracoes', [ConfiguracaoNotificacaoController::class, 'index']);
        Route::post('notificacoes/configuracoes', [ConfiguracaoNotificacaoController::class, 'store']);
        Route::get('notificacoes/configuracoes/{configuracao}', [ConfiguracaoNotificacaoController::class, 'show']);
        Route::put('notificacoes/configuracoes/{configuracao}', [ConfiguracaoNotificacaoController::class, 'update']);
        Route::patch('notificacoes/configuracoes/{configuracao}/ativo', [ConfiguracaoNotificacaoController::class, 'alterarAtivo']);
        Route::delete('notificacoes/configuracoes/{configuracao}', [ConfiguracaoNotificacaoController::class, 'destroy']);
        Route::post('notificacoes/preview', [ConfiguracaoNotificacaoController::class, 'preview']);
        Route::get('notificacoes/historico', [ConfiguracaoNotificacaoController::class, 'historico']);
        Route::post('notificacoes/disparar-agora', [ConfiguracaoNotificacaoController::class, 'dispararAgora']);

        Route::get('notificacoes/consumo', [ConfiguracaoNotificacaoController::class, 'consumo']);

        Route::get('notificacoes/contas/{conta}/preview', [ContaNotificacaoController::class, 'preview']);
        Route::post('notificacoes/contas/{conta}/enviar', [ContaNotificacaoController::class, 'enviar']);
    });
});

Route::middleware(['auth:sanctum', 'super_admin', 'ensure.senha.atualizada'])->prefix('platform')->group(function () {
    Route::get('notificacoes/tipos', [PlatformTiposNotificacaoController::class, 'index'])
        ->middleware('platform.permissao:planos,visualizar');
});
