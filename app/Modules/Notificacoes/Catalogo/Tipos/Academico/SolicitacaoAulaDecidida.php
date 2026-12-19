<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\SolicitacaoAula;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class SolicitacaoAulaDecidida extends TipoNotificacaoBase implements TipoEvento
{
    private const TIPOS = [
        SolicitacaoAula::TIPO_CRIACAO => 'criação de aula',
        SolicitacaoAula::TIPO_CANCELAMENTO => 'cancelamento de aula',
        SolicitacaoAula::TIPO_REPOSICAO => 'reposição de aula',
        SolicitacaoAula::TIPO_SUBSTITUICAO => 'substituição de professor',
    ];

    public function chave(): string
    {
        return 'solicitacao_aula_decidida';
    }

    public function nome(): string
    {
        return 'Resposta à solicitação do professor';
    }

    public function descricao(): string
    {
        return 'Avisa o professor quando a gestão aprova ou rejeita um pedido de criação, cancelamento, reposição ou substituição de aula.';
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
        return [self::PUBLICO_PROFESSOR];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_PROFESSOR];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome do professor',
            'solicitacao' => 'Tipo de solicitação',
            'resultado' => 'aprovada ou rejeitada',
            'motivo' => 'Motivo informado na decisão',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, sua solicitação de {solicitacao} foi {resultado}. {motivo}';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Carlos', 'solicitacao' => 'reposição de aula', 'resultado' => 'aprovada', 'motivo' => ''];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var SolicitacaoAula $referencia */
        $referencia->loadMissing('professor.usuario');

        return [Envio::sobre($referencia, $this->destinatarios->doProfessor($referencia->professor), [
            'solicitacao' => self::TIPOS[$referencia->tipo] ?? 'aula',
            'resultado' => $referencia->status === SolicitacaoAula::STATUS_APROVADA ? 'aprovada' : 'rejeitada',
            'motivo' => (string) $referencia->motivo_decisao,
        ])];
    }
}
