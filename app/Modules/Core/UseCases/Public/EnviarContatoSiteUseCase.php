<?php

namespace App\Modules\Core\UseCases\Public;

use App\Modules\Core\Contracts\ContatoSiteRepositoryInterface;
use App\Modules\Core\Mail\ContatoSiteMail;
use App\Modules\Core\Models\ContatoSite;
use App\Modules\Core\Support\PlatformSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnviarContatoSiteUseCase
{
    public function __construct(
        private readonly ContatoSiteRepositoryInterface $contatos,
        private readonly PlatformSettings $settings,
    ) {}

    /**
     * Registra a mensagem e notifica o destinatário configurado.
     * Honeypot preenchido: responde como sucesso sem gravar (o bot não aprende).
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?string $ip = null): ?ContatoSite
    {
        if (filled($data['website'] ?? null)) {
            return null;
        }

        unset($data['website']);

        $contato = $this->contatos->create([
            ...$data,
            'status' => ContatoSite::STATUS_NOVO,
            'ip' => $ip,
        ]);

        $this->notificar($contato);

        return $contato;
    }

    private function notificar(ContatoSite $contato): void
    {
        $destino = $this->settings->contatoEmailDestino();

        if (! filled($destino)) {
            return;
        }

        // Falha de e-mail não pode perder a mensagem (já gravada no painel).
        try {
            Mail::to($destino)->send(new ContatoSiteMail($contato));
        } catch (Throwable $e) {
            Log::error('Falha ao enviar e-mail de contato do site.', [
                'id_contato' => $contato->id,
                'erro' => $e->getMessage(),
            ]);
        }
    }
}
