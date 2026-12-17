<?php

namespace App\Modules\Notificacoes\Jobs;

use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Services\DisparoNotificacaoService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Roda a cada minuto. Cada notificação agendada ativa faz o lote do dia ao chegar o horário de envio;
 * tipos que suportam rodada incremental pegam, no resto do dia, o que foi criado ou alterado depois do lote.
 * No disparo manual o horário é ignorado, mas as regras de repetição continuam valendo.
 */
class ProcessarNotificacoesAgendadas implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly bool $manual = false,
        private readonly ?int $idInstituicao = null,
        private readonly ?int $idConfiguracao = null,
    ) {}

    public function handle(CatalogoTiposNotificacao $catalogo, DisparoNotificacaoService $disparo): void
    {
        $ids = $this->idInstituicao !== null
            ? collect([$this->idInstituicao])
            : Instituicao::where('status', Instituicao::STATUS_ATIVO)->pluck('id');

        foreach ($ids as $id) {
            InstituicaoContext::runWith((int) $id, null, fn () => $this->processarInstituicao($catalogo, $disparo));
        }
    }

    private function processarInstituicao(CatalogoTiposNotificacao $catalogo, DisparoNotificacaoService $disparo): void
    {
        $agendados = $catalogo->agendados();

        $configs = ConfiguracaoNotificacao::query()
            ->where('ativo', true)
            ->whereIn('chave_tipo', array_keys($agendados))
            ->when($this->idConfiguracao, fn ($query, $id) => $query->whereKey($id))
            ->get();

        if ($configs->isEmpty() || ! $disparo->whatsappConectado()) {
            return;
        }

        $disponiveis = $catalogo->disponiveisPara(Instituicao::find(InstituicaoContext::id()));

        foreach ($configs as $config) {
            $tipo = $agendados[$config->chave_tipo];
            if (! isset($disponiveis[$tipo->chave()])) {
                continue;
            }

            try {
                $this->processarConfig($config, $tipo, $disparo);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function processarConfig(ConfiguracaoNotificacao $config, TipoAgendado $tipo, DisparoNotificacaoService $disparo): void
    {
        $alteradosDesde = null;

        if (! $this->manual) {
            if (Carbon::now()->format('H:i') < ($config->horario_envio ?: '08:00')) {
                return;
            }

            $ultimo = $config->ultimo_processamento;
            if ($ultimo && $ultimo->isToday()) {
                if (! $tipo->suportaIncremental()) {
                    return;
                }
                $alteradosDesde = $ultimo;
            }
        }

        $inicio = Carbon::now();

        foreach ($tipo->coletar($config, $alteradosDesde) as $envio) {
            $disparo->disparar($config, $tipo, $envio);
        }

        if (! $this->manual) {
            $config->update(['ultimo_processamento' => $inicio]);
        }
    }
}
