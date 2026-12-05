<?php

namespace App\Modules\Core\Mail;

use App\Modules\Core\Models\ContatoSite;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notifica o time da plataforma sobre uma nova mensagem do formulário de contato.
 */
class ContatoSiteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ContatoSite $contato,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contato->email, $this->contato->nome)],
            subject: 'Novo contato pelo site: '.$this->contato->nome,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contato-site');
    }
}
