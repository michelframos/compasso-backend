<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\SolicitacaoAula;
use App\Modules\Academico\Models\SugestaoProgressao;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

/** Referência: SolicitacaoAula ou SugestaoProgressao recém-criada. */
class SolicitacaoPendenteGestor extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'solicitacao_pendente_gestor';
    }

    public function nome(): string
    {
        return 'Nova solicitação para aprovar (gestão)';
    }

    public function descricao(): string
    {
        return 'Avisa a gestão quando um professor pede alteração de aula ou sugere progressão de nível.';
    }

    public function categoria(): string
    {
        return 'interno';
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
            'professor' => 'Professor que fez o pedido',
            'solicitacao' => 'O que foi pedido',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, {professor} enviou uma solicitação de {solicitacao} aguardando sua aprovação no Compasso.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Ana (secretaria)', 'professor' => 'Carlos', 'solicitacao' => 'reposição de aula'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        $referencia->loadMissing('professor.usuario');

        $solicitacao = match (true) {
            $referencia instanceof SugestaoProgressao => 'progressão de nível',
            $referencia instanceof SolicitacaoAula => match ($referencia->tipo) {
                SolicitacaoAula::TIPO_CRIACAO => 'criação de aula',
                SolicitacaoAula::TIPO_CANCELAMENTO => 'cancelamento de aula',
                SolicitacaoAula::TIPO_REPOSICAO => 'reposição de aula',
                default => 'substituição de professor',
            },
            default => 'alteração',
        };

        return [Envio::sobre($referencia, $this->destinatarios->gestores(), [
            'professor' => (string) ($referencia->professor?->usuario?->nome ?? 'Um professor'),
            'solicitacao' => $solicitacao,
        ])];
    }
}
