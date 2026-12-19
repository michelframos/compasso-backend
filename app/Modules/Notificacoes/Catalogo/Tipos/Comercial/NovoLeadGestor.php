<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Comercial;

use App\Modules\Comercial\Models\Lead;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class NovoLeadGestor extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'novo_lead_gestor';
    }

    public function nome(): string
    {
        return 'Novo interessado (gestão)';
    }

    public function descricao(): string
    {
        return 'Avisa a gestão assim que um novo lead é cadastrado, para o contato ser feito rápido.';
    }

    public function categoria(): string
    {
        return 'interno';
    }

    public function moduloRequerido(): ?string
    {
        return 'leads';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_GESTOR];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_GESTOR];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'lead' => 'Nome do interessado',
            'telefone' => 'Telefone do interessado',
            'email' => 'E-mail do interessado',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Novo interessado cadastrado: {lead} (tel. {telefone}, e-mail {email}).';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Ana (secretaria)', 'lead' => 'Juliana', 'telefone' => '(11) 98888-7777', 'email' => 'juliana@email.com'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Lead $referencia */
        return [Envio::sobre($referencia, $this->destinatarios->gestores(), [
            'lead' => (string) $referencia->nome,
            'telefone' => (string) ($referencia->telefone ?: '-'),
            'email' => (string) ($referencia->email ?: '-'),
        ])];
    }
}
