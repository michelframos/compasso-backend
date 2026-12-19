<?php

namespace Tests\Concerns;

use App\Modules\Core\Models\Instituicao;
use App\Modules\Notificacoes\Contracts\WhatsappGatewayInterface;
use App\Modules\Notificacoes\Domain\MensagemNotificacao;
use App\Modules\Notificacoes\Models\ConfiguracaoWhatsapp;

/** Troca o provedor de WhatsApp por um fake que guarda as mensagens enviadas (a fila roda síncrona nos testes). */
trait FakeWhatsappGateway
{
    /** @var list<array{numero: string, mensagem: MensagemNotificacao}> */
    protected array $mensagensEnviadas = [];

    protected function fakeWhatsapp(): void
    {
        $enviadas = &$this->mensagensEnviadas;

        $this->app->instance(WhatsappGatewayInterface::class, new class($enviadas) implements WhatsappGatewayInterface
        {
            public function __construct(private array &$enviadas) {}

            public function status(string $instance): string
            {
                return self::STATUS_CONNECTED;
            }

            public function connect(string $instance): ?string
            {
                return null;
            }

            public function reconnect(string $instance): ?string
            {
                return null;
            }

            public function disconnect(string $instance): void {}

            public function sendText(string $instance, string $numero, string $texto): void
            {
                $this->sendTemplate($instance, $numero, MensagemNotificacao::texto($texto));
            }

            public function sendTemplate(string $instance, string $numero, MensagemNotificacao $mensagem): void
            {
                $this->enviadas[] = ['numero' => $numero, 'mensagem' => $mensagem];
            }
        });
    }

    protected function conectarWhatsapp(Instituicao $instituicao): void
    {
        $this->naInstituicao($instituicao, fn () => ConfiguracaoWhatsapp::create([
            'instance_name' => 'escola',
            'status' => WhatsappGatewayInterface::STATUS_CONNECTED,
        ]));
    }

    /** @return list<string> */
    protected function textosEnviados(): array
    {
        return array_map(fn (array $envio) => $envio['mensagem']->textoRenderizado, $this->mensagensEnviadas);
    }

    /** @return list<string> */
    protected function numerosNotificados(): array
    {
        return array_map(fn (array $envio) => $envio['numero'], $this->mensagensEnviadas);
    }
}
