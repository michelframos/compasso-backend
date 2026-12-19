<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Eventos;

use App\Modules\Bilheteria\Models\Ingresso;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class IngressoComprado extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'ingresso_comprado';
    }

    public function nome(): string
    {
        return 'Ingresso enviado ao comprador';
    }

    public function descricao(): string
    {
        return 'Envia o link do ingresso ao comprador (quando o telefone dele foi informado na venda).';
    }

    public function categoria(): string
    {
        return 'eventos';
    }

    public function moduloRequerido(): ?string
    {
        return 'bilheteria';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_CONTATO];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_CONTATO];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome do comprador',
            'espetaculo' => 'Espetáculo',
            'data' => 'Data do evento',
            'horario' => 'Horário do evento',
            'numero' => 'Número do ingresso',
            'link' => 'Link do ingresso',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! Seu ingresso nº {numero} para "{espetaculo}" em {data} às {horario}: {link}';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Roberto', 'espetaculo' => 'Recital de Inverno', 'data' => '28/06/2027', 'horario' => '19:00', 'numero' => '0042', 'link' => 'https://app.compasso.com.br/ingresso/abc123'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Ingresso $referencia */
        $referencia->loadMissing('espetaculo');
        $path = $referencia->urlPublicaPath();

        return [Envio::sobre($referencia, $this->destinatarios->doContato($referencia->comprador_nome, $referencia->comprador_telefone), [
            'espetaculo' => (string) $referencia->espetaculo?->titulo,
            'data' => self::data($referencia->espetaculo?->data_evento),
            'horario' => self::hora($referencia->espetaculo?->hora_evento),
            'numero' => (string) $referencia->numero,
            'link' => $path ? rtrim((string) config('app.frontend_url', config('app.url')), '/').$path : '-',
        ])];
    }
}
