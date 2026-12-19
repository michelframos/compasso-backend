<?php

namespace App\Modules\Notificacoes\Providers;

use App\Modules\Core\Contracts\DispararNotificacaoEventoPort;
use App\Modules\Core\Contracts\EnviarAvisoTurmaPort;
use App\Modules\Core\Contracts\PlanoEntitlementResolverInterface;
use App\Modules\Notificacoes\Adapters\DispararNotificacaoEventoAdapter;
use App\Modules\Notificacoes\Adapters\EnviarAvisoTurmaAdapter;
use App\Modules\Notificacoes\Adapters\WhatsappHttpApiAdapter;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\Tipos;
use App\Modules\Notificacoes\Contracts\WhatsappGatewayInterface;
use App\Modules\Notificacoes\Models\ConfiguracaoWhatsapp;
use App\Modules\Notificacoes\Services\NotificationChannelResolver;
use App\Modules\Notificacoes\Strategies\EmailNotificationStrategy;
use App\Modules\Notificacoes\Strategies\WhatsappNotificationStrategy;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class NotificacoesServiceProvider extends ServiceProvider
{
    /** Ordem de exibição no catálogo da Central de Notificações. */
    private const TIPOS = [
        Tipos\Financeiro\ContaVencimento::class,
        Tipos\Financeiro\ContaAtraso::class,
        Tipos\Financeiro\PagamentoConfirmado::class,
        Tipos\Financeiro\FimMatricula::class,
        Tipos\Academico\AulaLembrete::class,
        Tipos\Academico\AulaAlterada::class,
        Tipos\Academico\FaltasConsecutivas::class,
        Tipos\Academico\BoasVindasMatricula::class,
        Tipos\Academico\ReposicaoDecidida::class,
        Tipos\Academico\JustificativaDecidida::class,
        Tipos\Academico\MaterialPublicado::class,
        Tipos\Academico\AvaliacaoRegistrada::class,
        Tipos\Academico\CertificadoEmitido::class,
        Tipos\Academico\ProgressaoDecidida::class,
        Tipos\Academico\AvisoTurma::class,
        Tipos\Comercial\LeadBoasVindas::class,
        Tipos\Comercial\LeadRetorno::class,
        Tipos\Comercial\Aniversario::class,
        Tipos\Eventos\EnsaioAgendado::class,
        Tipos\Eventos\EnsaioLembrete::class,
        Tipos\Eventos\ApresentacaoLembrete::class,
        Tipos\Eventos\IngressoComprado::class,
        Tipos\Instrumentos\DevolucaoInstrumento::class,
        Tipos\Financeiro\AlertaInadimplenciaGestor::class,
        Tipos\Comercial\NovoLeadGestor::class,
        Tipos\Academico\SolicitacaoPendenteGestor::class,
        Tipos\Academico\SolicitacaoAulaDecidida::class,
        Tipos\Interno\ResumoDiaProfessor::class,
        Tipos\Interno\FechamentoProfessor::class,
    ];

    public function register(): void
    {
        // Novos provedores (ex.: API oficial da Meta) entram aqui com seu próprio adapter.
        $this->app->bind(WhatsappGatewayInterface::class, fn () => match ((string) config('services.whatsapp.provedor', ConfiguracaoWhatsapp::PROVEDOR_EVOLUTION)) {
            default => new WhatsappHttpApiAdapter(
                (string) config('services.whatsapp.url'),
                config('services.whatsapp.api_key'),
                (int) config('services.whatsapp.timeout', 15),
            ),
        });

        $this->app->tag([
            EmailNotificationStrategy::class,
            WhatsappNotificationStrategy::class,
        ], 'notification.channels');

        $this->app->bind(NotificationChannelResolver::class, fn ($app) => new NotificationChannelResolver(
            $app->tagged('notification.channels'),
        ));

        $this->app->singleton(CatalogoTiposNotificacao::class, fn ($app) => new CatalogoTiposNotificacao(
            $app,
            $app->make(PlanoEntitlementResolverInterface::class),
            self::TIPOS,
        ));

        $this->app->bind(EnviarAvisoTurmaPort::class, EnviarAvisoTurmaAdapter::class);
        $this->app->bind(DispararNotificacaoEventoPort::class, DispararNotificacaoEventoAdapter::class);
    }

    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__.'/../routes.php');
    }
}
