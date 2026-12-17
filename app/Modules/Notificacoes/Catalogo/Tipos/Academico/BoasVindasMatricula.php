<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\Matricula;
use App\Modules\Academico\Models\TurmaHorario;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class BoasVindasMatricula extends TipoNotificacaoBase implements TipoEvento
{
    private const DIAS = ['segunda' => 'segunda', 'terca' => 'terça', 'quarta' => 'quarta', 'quinta' => 'quinta', 'sexta' => 'sexta', 'sabado' => 'sábado', 'domingo' => 'domingo'];

    public function chave(): string
    {
        return 'boas_vindas_matricula';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Boas-vindas na matrícula';
    }

    public function descricao(): string
    {
        return 'Dá as boas-vindas ao novo aluno com curso, horários e professor logo após a matrícula.';
    }

    public function categoria(): string
    {
        return 'academico';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_ALUNO, self::PUBLICO_RESPONSAVEIS];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'curso' => 'Curso ou turma',
            'horarios' => 'Dias e horários da turma',
            'professor' => 'Professor',
            'data_inicio' => 'Data de início',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Seja bem-vindo(a), {aluno}! Sua matrícula em {curso} está confirmada. Horários: {horarios}. Professor: {professor}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'curso' => 'Piano · Iniciante', 'horarios' => 'segunda 14:00–15:00', 'professor' => 'Carlos', 'data_inicio' => '10/01/2027'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Matricula $referencia */
        $referencia->loadMissing(['aluno.usuario', 'aluno.responsaveis.usuario', 'turma.curso', 'turma.nivel', 'turma.horarios', 'turma.professor.usuario', 'curso', 'professor.usuario']);
        $turma = $referencia->turma;

        $horarios = $turma?->horarios
            ->map(fn (TurmaHorario $h) => sprintf('%s %s–%s', self::DIAS[$h->dia_semana] ?? $h->dia_semana, self::hora($h->hora_inicio), self::hora($h->hora_termino)))
            ->implode(', ');

        return [$this->paraAluno($config, $referencia, $referencia->aluno, [
            'curso' => $turma ? $turma->apelido() : (string) ($referencia->curso?->nome ?? ''),
            'horarios' => $horarios ?: 'a combinar',
            'professor' => (string) ($turma?->professor?->usuario?->nome ?? $referencia->professor?->usuario?->nome ?? ''),
            'data_inicio' => self::data($turma?->data_inicio ?? $referencia->data),
        ])];
    }
}
