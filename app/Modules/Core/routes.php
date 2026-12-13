<?php

use App\Modules\Core\Http\Controllers\AssinaturaController;
use App\Modules\Core\Http\Controllers\AuthController;
use App\Modules\Core\Http\Controllers\BillingAssinaturaController;
use App\Modules\Core\Http\Controllers\ConfiguracaoCobrancaOnlineController;
use App\Modules\Core\Http\Controllers\ConfiguracaoEmpresaController;
use App\Modules\Core\Http\Controllers\InstituicaoController;
use App\Modules\Core\Http\Controllers\PlatformConfigController;
use App\Modules\Core\Http\Controllers\PlatformCupomAssinaturaController;
use App\Modules\Core\Http\Controllers\PlatformConfiguracoesController;
use App\Modules\Core\Http\Controllers\PlatformImpersonationController;
use App\Modules\Core\Http\Controllers\PlatformInstituicaoController;
use App\Modules\Core\Http\Controllers\PlatformInstituicaoFinanceiroController;
use App\Modules\Core\Http\Controllers\PlatformInstituicaoSubcontaController;
use App\Modules\Core\Http\Controllers\PlatformContatoSiteController;
use App\Modules\Core\Http\Controllers\PlatformDepoimentoController;
use App\Modules\Core\Http\Controllers\PlatformFaqController;
use App\Modules\Core\Http\Controllers\PlatformPaginaSiteController;
use App\Modules\Core\Http\Controllers\PlatformPerfilController;
use App\Modules\Core\Http\Controllers\PlatformPlanoAssinaturaController;
use App\Modules\Core\Http\Controllers\PlatformUsuarioController;
use App\Modules\Core\Http\Controllers\PlatformSiteModuloController;
use App\Modules\Core\Http\Controllers\PlatformSolicitacaoAssinaturaController;
use App\Modules\Core\Http\Controllers\LocalidadeController;
use App\Modules\Core\Http\Controllers\MeController;
use App\Modules\Core\Http\Controllers\ModuloInstituicaoController;
use App\Modules\Core\Http\Controllers\ComunicacaoProfessorController;
use App\Modules\Core\Http\Controllers\PermissoesProfessorController;
use App\Modules\Core\Http\Controllers\PasswordResetController;
use App\Modules\Core\Http\Controllers\PublicConteudoController;
use App\Modules\Core\Http\Controllers\PublicController;
use App\Modules\Core\Http\Controllers\RegistroEscolaController;
use App\Modules\Core\Http\Controllers\UserController;
use App\Modules\Core\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Rotas do módulo Core (Identity + Configurações).
| Prefixadas com /api pelo CoreServiceProvider.
*/

Route::prefix('public')->group(function () {
    Route::get('planos', [PublicController::class, 'planos']);
    Route::get('depoimentos', [PublicController::class, 'depoimentos']);
    Route::get('modulos', [PublicController::class, 'modulos']);
    Route::get('config', [PublicController::class, 'config']);
    Route::post('signup', [PublicController::class, 'signup'])
        ->middleware('throttle:5,1');

    // Conteúdo gerenciável pelo painel Platform (FAQ, termos/privacidade, contato).
    Route::get('faqs', [PublicConteudoController::class, 'faqs']);
    Route::get('paginas/{pagina}', [PublicConteudoController::class, 'pagina'])
        ->whereIn('pagina', ['termos', 'privacidade']);
    Route::post('contato', [PublicConteudoController::class, 'contato'])
        ->middleware('throttle:5,1');
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/registrar-escola', [RegistroEscolaController::class, 'store'])
    ->middleware('throttle:5,1');
Route::post('/ativacao/reenviar', [RegistroEscolaController::class, 'reenviarCodigo'])
    ->middleware('throttle:5,1');
Route::middleware('throttle:login')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/platform/login', [AuthController::class, 'platformLogin']);
    Route::post('/aluno/login', [AuthController::class, 'alunoLogin']);
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return new UserResource($request->user());
    });
    Route::put('/me/senha', [MeController::class, 'updateSenha']);

    Route::middleware('ensure.senha.atualizada')->prefix('me/perfil')->group(function () {
        Route::get('/', [MeController::class, 'showPerfil']);
        Route::put('/', [MeController::class, 'updatePerfil']);
        Route::post('foto', [MeController::class, 'updateFoto']);
        Route::delete('foto', [MeController::class, 'destroyFoto']);
    });

    Route::get('/instituicoes/mine', [InstituicaoController::class, 'mine']);
    Route::post('/instituicoes/switch', [InstituicaoController::class, 'switch']);

    Route::middleware('ensure.instituicao.membership')->group(function () {
        Route::middleware('role:secretaria,admin')->group(function () {
            Route::apiResource('users', UserController::class);
            Route::get('configuracao-empresa', [ConfiguracaoEmpresaController::class, 'show']);
            Route::put('configuracao-empresa', [ConfiguracaoEmpresaController::class, 'update']);
        });

        Route::middleware('role:admin')->prefix('assinatura')->group(function () {
            Route::get('planos', [AssinaturaController::class, 'planos']);
            Route::get('solicitacao', [AssinaturaController::class, 'solicitacaoAtual']);
            Route::post('solicitar', [AssinaturaController::class, 'solicitar']);

            Route::get('atual', [BillingAssinaturaController::class, 'atual']);
            Route::get('pagamentos', [BillingAssinaturaController::class, 'pagamentos']);
            Route::post('regularizar/upgrade', [BillingAssinaturaController::class, 'regularizarUpgrade']);
            Route::post('cupom/validar', [BillingAssinaturaController::class, 'validarCupom'])
                ->middleware('throttle:30,1');
            Route::post('checkout', [BillingAssinaturaController::class, 'checkout']);
            Route::get('checkout/{assinaturaCobranca}', [BillingAssinaturaController::class, 'showCheckout']);
            Route::post('cancelar', [BillingAssinaturaController::class, 'cancelar']);
            Route::post('mudar-plano/simular', [BillingAssinaturaController::class, 'simularMudancaPlano']);
            Route::post('mudar-plano', [BillingAssinaturaController::class, 'mudarPlano']);
            Route::get('subconta', [BillingAssinaturaController::class, 'subconta']);
            Route::post('subconta', [BillingAssinaturaController::class, 'provisionarSubconta']);
            Route::put('subconta/saque', [BillingAssinaturaController::class, 'atualizarSaque']);
        });

        Route::middleware('role:admin')->prefix('configuracao-cobranca-online')->group(function () {
            Route::get('/', [ConfiguracaoCobrancaOnlineController::class, 'show']);
            Route::put('/', [ConfiguracaoCobrancaOnlineController::class, 'atualizar']);
        });

        Route::middleware('role:admin')->prefix('instituicao/modulos')->group(function () {
            Route::get('/', [ModuloInstituicaoController::class, 'index']);
            Route::put('{modulo}', [ModuloInstituicaoController::class, 'update']);
        });

        Route::middleware('role:admin')->prefix('instituicao/comunicacao-professor')->group(function () {
            Route::get('/', [ComunicacaoProfessorController::class, 'show']);
            Route::put('/', [ComunicacaoProfessorController::class, 'update']);
        });

        Route::middleware('role:admin')->prefix('instituicao/permissoes-professor')->group(function () {
            Route::get('/', [PermissoesProfessorController::class, 'show']);
            Route::put('/', [PermissoesProfessorController::class, 'update']);
        });
    });

    Route::get('/estados', [LocalidadeController::class, 'estados']);
    Route::get('/estados/{estadoId}/cidades', [LocalidadeController::class, 'cidades']);
    Route::get('/cep/{cep}', [LocalidadeController::class, 'cep'])
        ->where('cep', '[0-9]{5}-?[0-9]{3}')
        ->middleware('throttle:30,1');

    Route::post('platform/stop-impersonation', [PlatformImpersonationController::class, 'stop']);

    Route::middleware(['super_admin', 'ensure.senha.atualizada'])->prefix('platform')->group(function () {
        Route::get('config', [PlatformConfigController::class, 'show']);
        // Permissões por tela: platform.permissao:{tela}[,{permissao}] (método HTTP define a permissão quando omitida).
        Route::get('configuracoes', [PlatformConfiguracoesController::class, 'show'])
            ->middleware('platform.permissao:configuracoes,visualizar');
        Route::put('configuracoes', [PlatformConfiguracoesController::class, 'update'])
            ->middleware('platform.permissao:configuracoes,editar');
        Route::post('configuracoes/billing/testar', [PlatformConfiguracoesController::class, 'testBilling'])
            ->middleware('platform.permissao:configuracoes,editar');

        Route::get('instituicoes/{instituicao}/usuarios', [PlatformInstituicaoController::class, 'usuarios'])
            ->middleware('platform.permissao:instituicoes,visualizar');
        Route::get('instituicoes/{instituicao}/financeiro', [PlatformInstituicaoFinanceiroController::class, 'show'])
            ->middleware('platform.permissao:instituicoes,visualizar');
        Route::post('instituicoes/{instituicao}/impersonate', [PlatformInstituicaoController::class, 'impersonate'])
            ->middleware('platform.permissao:instituicoes,editar');
        Route::post('instituicoes/{instituicao}/subconta', [PlatformInstituicaoSubcontaController::class, 'store'])
            ->middleware('platform.permissao:instituicoes,editar');
        Route::apiResource('instituicoes', PlatformInstituicaoController::class)
            ->parameters(['instituicoes' => 'instituicao'])
            ->middleware('platform.permissao:instituicoes');

        Route::apiResource('planos', PlatformPlanoAssinaturaController::class)
            ->middleware('platform.permissao:planos');

        Route::apiResource('cupons', PlatformCupomAssinaturaController::class)
            ->parameters(['cupons' => 'cupom'])
            ->middleware('platform.permissao:cupons');

        Route::post('depoimentos/{depoimento}/aprovar', [PlatformDepoimentoController::class, 'aprovar'])
            ->middleware('platform.permissao:depoimentos,editar');
        Route::post('depoimentos/{depoimento}/ocultar', [PlatformDepoimentoController::class, 'ocultar'])
            ->middleware('platform.permissao:depoimentos,editar');
        Route::apiResource('depoimentos', PlatformDepoimentoController::class)
            ->middleware('platform.permissao:depoimentos');

        Route::post('modulos/{modulo}/aprovar', [PlatformSiteModuloController::class, 'aprovar'])
            ->middleware('platform.permissao:modulos,editar');
        Route::post('modulos/{modulo}/ocultar', [PlatformSiteModuloController::class, 'ocultar'])
            ->middleware('platform.permissao:modulos,editar');
        Route::apiResource('modulos', PlatformSiteModuloController::class)
            ->middleware('platform.permissao:modulos');

        Route::apiResource('faqs', PlatformFaqController::class)
            ->middleware('platform.permissao:faqs');

        Route::get('paginas', [PlatformPaginaSiteController::class, 'index'])
            ->middleware('platform.permissao:paginas,visualizar');
        Route::get('paginas/{pagina}', [PlatformPaginaSiteController::class, 'show'])
            ->middleware('platform.permissao:paginas,visualizar');
        Route::put('paginas/{pagina}', [PlatformPaginaSiteController::class, 'update'])
            ->middleware('platform.permissao:paginas,editar');

        Route::apiResource('contatos', PlatformContatoSiteController::class)
            ->only(['index', 'show', 'update', 'destroy'])
            ->middleware('platform.permissao:contatos');

        Route::get('solicitacoes', [PlatformSolicitacaoAssinaturaController::class, 'index'])
            ->middleware('platform.permissao:solicitacoes,visualizar');
        Route::post('solicitacoes/{solicitacao}/aprovar', [PlatformSolicitacaoAssinaturaController::class, 'aprovar'])
            ->middleware('platform.permissao:solicitacoes,editar');
        Route::post('solicitacoes/{solicitacao}/rejeitar', [PlatformSolicitacaoAssinaturaController::class, 'rejeitar'])
            ->middleware('platform.permissao:solicitacoes,editar');

        // Usuários e perfis do painel
        Route::get('perfis/telas', [PlatformPerfilController::class, 'telas'])
            ->middleware('platform.permissao:perfis,visualizar');
        Route::apiResource('perfis', PlatformPerfilController::class)
            ->parameters(['perfis' => 'perfil'])
            ->middleware('platform.permissao:perfis');

        Route::post('usuarios/{usuario}/ativar', [PlatformUsuarioController::class, 'ativar'])
            ->middleware('platform.permissao:usuarios,editar');
        Route::post('usuarios/{usuario}/desativar', [PlatformUsuarioController::class, 'desativar'])
            ->middleware('platform.permissao:usuarios,editar');
        Route::apiResource('usuarios', PlatformUsuarioController::class)
            ->middleware('platform.permissao:usuarios');
    });
});
