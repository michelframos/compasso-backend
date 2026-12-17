<?php

namespace App\Modules\Notificacoes\Services;

use App\Modules\Core\Contracts\PlanoEntitlementResolverInterface;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoNotificacao;
use App\Modules\Notificacoes\Contracts\WhatsappGatewayInterface;
use App\Modules\Notificacoes\Domain\MensagemNotificacao;
use App\Modules\Notificacoes\Jobs\EnviarMensagemWhatsappJob;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Models\ConfiguracaoWhatsapp;
use App\Modules\Notificacoes\Models\NotificacaoDisparada;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Único caminho de envio das notificações da Central: evita repetição, respeita intervalo e limite de envios,
 * aplica a cota diária da escola e espaça os jobs para não sobrecarregar o número de WhatsApp.
 */
class DisparoNotificacaoService
{
    private int $enfileirados = 0;

    public function __construct(
        private readonly PlanoEntitlementResolverInterface $entitlements,
    ) {}

    public function whatsappConectado(): bool
    {
        return ConfiguracaoWhatsapp::first()?->status === WhatsappGatewayInterface::STATUS_CONNECTED;
    }

    /** @return int quantidade de mensagens enfileiradas */
    public function disparar(ConfiguracaoNotificacao $config, TipoNotificacao $tipo, Envio $envio): int
    {
        $template = trim((string) $config->template_mensagem) ?: $tipo->templatePadrao();
        $total = 0;
        $cota = $this->cotaDiaria();

        foreach ($envio->destinatarios as $destinatario) {
            if (! $envio->permiteRepetir && ! $this->podeEnviar($config, $tipo, $envio, $destinatario->numero)) {
                continue;
            }

            if ($this->enviadasHoje() >= $cota) {
                Log::warning('Cota diária de WhatsApp esgotada; notificações restantes ficam para o próximo dia.', [
                    'configuracao' => $config->id,
                ]);

                break;
            }

            $variaveis = array_merge(['nome' => $destinatario->nome], $envio->variaveis);

            $registro = NotificacaoDisparada::create([
                'configuracao_notificacao_id' => $config->id,
                'referencia_type' => $envio->referenciaType,
                'referencia_id' => $envio->referenciaId,
                'canal' => 'whatsapp',
                'numero_whatsapp' => $destinatario->numero,
                'status' => 'pendente',
                'tentativas' => 0,
            ]);

            $mensagem = new MensagemNotificacao(
                textoRenderizado: TemplateNotificacao::renderizar($template, $variaveis),
                chaveTipo: $tipo->chave(),
                templateExterno: $config->template_externo_nome,
                idioma: $config->template_idioma ?: 'pt_BR',
                parametros: TemplateNotificacao::parametrosOrdenados($tipo, $variaveis),
            );

            $atraso = $this->enfileirados * (int) config('services.whatsapp.intervalo_segundos', 3);
            EnviarMensagemWhatsappJob::dispatch($registro->id, $destinatario->numero, $mensagem)
                ->delay($atraso > 0 ? now()->addSeconds($atraso) : null);

            $this->enfileirados++;
            $total++;
        }

        return $total;
    }

    /** Sem intervalo de repetição no tipo, cada registro é notificado uma única vez por número. */
    private function podeEnviar(ConfiguracaoNotificacao $config, TipoNotificacao $tipo, Envio $envio, string $numero): bool
    {
        $anteriores = NotificacaoDisparada::query()
            ->where('configuracao_notificacao_id', $config->id)
            ->where('referencia_type', $envio->referenciaType)
            ->where('referencia_id', $envio->referenciaId)
            ->where('numero_whatsapp', $numero)
            ->whereIn('status', ['enviado', 'pendente'])
            ->when($envio->repeteDesde, fn ($query, $desde) => $query->where('created_at', '>=', $desde));

        $ultimo = (clone $anteriores)->latest('id')->first();
        if (! $ultimo) {
            return true;
        }

        if (! array_key_exists('intervalo_repeticao', $tipo->camposComuns())) {
            return false;
        }

        $base = Carbon::parse($ultimo->disparado_em ?? $ultimo->created_at)->startOfDay();
        if (Carbon::today()->lt($base->addDays(max(1, (int) $config->intervalo_repeticao)))) {
            return false;
        }

        $maximo = (int) $config->max_repeticoes;

        return $maximo <= 0 || (clone $anteriores)->count() < $maximo;
    }

    /** Mensagens de WhatsApp por dia permitidas pelo plano da escola atual. */
    public function cotaDiaria(): int
    {
        $instituicao = InstituicaoContext::instituicao() ?? Instituicao::find(InstituicaoContext::id());

        return $instituicao
            ? $this->entitlements->cotaWhatsappDiaria($instituicao)
            : (int) config('services.whatsapp.cota_diaria', 1000);
    }

    public function enviadasHoje(): int
    {
        return NotificacaoDisparada::query()
            ->where('canal', 'whatsapp')
            ->where('created_at', '>=', Carbon::today())
            ->count();
    }
}
