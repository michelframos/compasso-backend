<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\MaterialTurma;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class MaterialPublicado extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'material_publicado';
    }

    public function nome(): string
    {
        return 'Novo material da turma';
    }

    public function descricao(): string
    {
        return 'Avisa os alunos quando um material é publicado para a turma.';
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
            'titulo' => 'Título do material',
            'turma' => 'Turma',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, há um novo material na turma {turma}: "{titulo}". Acesse pelo Compasso.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'titulo' => 'Partitura - Für Elise', 'turma' => 'Piano · Iniciante'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var MaterialTurma $referencia */
        if (! $referencia->publico) {
            return;
        }

        $referencia->loadMissing(['turma.curso', 'turma.nivel']);
        $variaveis = ['titulo' => (string) $referencia->titulo, 'turma' => (string) $referencia->turma?->apelido()];

        foreach ($this->destinatarios->alunosDaTurma($referencia->id_turma) as $aluno) {
            yield $this->paraAluno($config, $referencia, $aluno, $variaveis);
        }
    }
}
