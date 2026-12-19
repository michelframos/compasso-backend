<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\JustificativaFalta;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class JustificativaDecidida extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'justificativa_decidida';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Resposta à justificativa de falta';
    }

    public function descricao(): string
    {
        return 'Informa se a justificativa ou o aviso de falta foi aceito ou recusado.';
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
            'resultado' => 'aceita ou recusada',
            'data_aula' => 'Data da aula',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, a justificativa de falta de {aluno} na aula de {data_aula} foi {resultado}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'resultado' => 'aceita', 'data_aula' => '08/01/2027'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var JustificativaFalta $referencia */
        $referencia->loadMissing(['aluno.usuario', 'aluno.responsaveis.usuario', 'aula']);

        return [$this->paraAluno($config, $referencia, $referencia->aluno, [
            'resultado' => $referencia->status === JustificativaFalta::STATUS_ACEITA ? 'aceita' : 'recusada',
            'data_aula' => self::data($referencia->aula?->data),
        ])];
    }
}
