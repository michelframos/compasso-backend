<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\AulaTurma;
use App\Modules\Core\Contracts\DispararNotificacaoEventoPort;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

/**
 * Contexto: acao (cancelada, remarcada, excluida ou professor), data e hora anteriores
 * e, na remarcação, nova_data e novo_horario.
 */
class AulaAlterada extends TipoNotificacaoBase implements TipoEvento
{
    public const CANCELADA = DispararNotificacaoEventoPort::AULA_CANCELADA;
    public const REMARCADA = DispararNotificacaoEventoPort::AULA_REMARCADA;
    public const EXCLUIDA = DispararNotificacaoEventoPort::AULA_EXCLUIDA;
    public const PROFESSOR = DispararNotificacaoEventoPort::AULA_TROCA_PROFESSOR;

    public function chave(): string
    {
        return 'aula_alterada';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Aula cancelada ou remarcada';
    }

    public function descricao(): string
    {
        return 'Avisa na hora quando uma aula é cancelada, remarcada, excluída ou muda de professor.';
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
            'data' => 'Data original da aula',
            'horario' => 'Horário original',
            'situacao' => 'O que aconteceu (ex.: "remarcada para 15/01 às 14:00")',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, a aula de {curso} do dia {data} às {horario} foi {situacao}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'curso' => 'Piano · Iniciante', 'data' => '12/01/2027', 'horario' => '14:00', 'situacao' => 'remarcada para 15/01/2027 às 16:00'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var AulaTurma $referencia */
        $referencia->loadMissing(['turma.curso', 'turma.nivel', 'curso', 'professor.usuario']);

        $situacao = match ($contexto['acao'] ?? self::CANCELADA) {
            self::REMARCADA => sprintf('remarcada para %s às %s', self::data($contexto['nova_data'] ?? null), self::hora($contexto['novo_horario'] ?? null)),
            self::EXCLUIDA => 'retirada da agenda',
            self::PROFESSOR => 'transferida para o professor '.($referencia->professor?->usuario?->nome ?? 'substituto'),
            default => 'cancelada',
        };

        $variaveis = [
            'curso' => $referencia->turma ? $referencia->turma->apelido() : (string) ($referencia->curso?->nome ?? 'aula individual'),
            'data' => self::data($contexto['data_anterior'] ?? $referencia->data),
            'horario' => self::hora($contexto['hora_anterior'] ?? $referencia->hora_inicio),
            'situacao' => $situacao,
        ];

        foreach ($this->destinatarios->alunosDaAula($referencia) as $aluno) {
            yield $this->paraAluno($config, $referencia, $aluno, $variaveis, permiteRepetir: true);
        }
    }
}
