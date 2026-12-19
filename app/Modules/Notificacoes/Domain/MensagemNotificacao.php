<?php

namespace App\Modules\Notificacoes\Domain;

/**
 * Mensagem entregue ao provedor de WhatsApp.
 * O provedor atual envia o texto renderizado; a API oficial da Meta usará o template aprovado com os parâmetros posicionais.
 */
final readonly class MensagemNotificacao
{
    /** @param  list<string>  $parametros  na ordem das variáveis do tipo ({{1}}, {{2}}...) */
    public function __construct(
        public string $textoRenderizado,
        public ?string $chaveTipo = null,
        public ?string $templateExterno = null,
        public string $idioma = 'pt_BR',
        public array $parametros = [],
    ) {}

    public static function texto(string $texto): self
    {
        return new self($texto);
    }
}
