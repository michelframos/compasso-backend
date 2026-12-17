<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\AvaliacaoAluno;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class AvaliacaoRegistrada extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'avaliacao_registrada';
    }

    public function nome(): string
    {
        return 'Avaliação registrada';
    }

    public function descricao(): string
    {
        return 'Avisa quando o professor registra uma avaliação do aluno.';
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
            'avaliacao' => 'Tipo de avaliação',
            'resultado' => 'Nota ou conceito',
            'data' => 'Data da avaliação',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, a avaliação de {aluno} ({avaliacao}) foi registrada: {resultado}. Confira os detalhes no Compasso.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'avaliacao' => 'prova prática', 'resultado' => '9,5', 'data' => '15/01/2027'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var AvaliacaoAluno $referencia */
        $referencia->loadMissing(['aluno.usuario', 'aluno.responsaveis.usuario']);

        $resultado = $referencia->nota !== null
            ? number_format((float) $referencia->nota, 1, ',', '.')
            : (string) ($referencia->conceito ?: '-');

        return [$this->paraAluno($config, $referencia, $referencia->aluno, [
            'avaliacao' => (string) $referencia->tipo,
            'resultado' => $resultado,
            'data' => self::data($referencia->data),
        ])];
    }
}
