<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\SolicitacaoReposicao;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class ReposicaoDecidida extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'reposicao_decidida';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Resposta ao pedido de reposição';
    }

    public function descricao(): string
    {
        return 'Informa ao aluno se o pedido de reposição de aula foi aprovado ou recusado.';
    }

    public function categoria(): string
    {
        return 'academico';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'resultado' => 'aprovado ou recusado',
            'data_reposicao' => 'Data da aula de reposição',
            'horario_reposicao' => 'Horário da reposição',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, o pedido de reposição de {aluno} foi {resultado}. Reposição: {data_reposicao} às {horario_reposicao}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'resultado' => 'aprovado', 'data_reposicao' => '20/01/2027', 'horario_reposicao' => '15:00'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var SolicitacaoReposicao $referencia */
        $referencia->loadMissing(['aluno.usuario', 'aluno.responsaveis.usuario', 'destino']);

        return [$this->paraAluno($config, $referencia, $referencia->aluno, [
            'resultado' => $referencia->status === SolicitacaoReposicao::STATUS_APROVADA ? 'aprovado' : 'recusado',
            'data_reposicao' => self::data($referencia->destino?->data),
            'horario_reposicao' => self::hora($referencia->destino?->hora_inicio),
        ])];
    }
}
