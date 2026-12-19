<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Models\AulaTurma;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class AulaLembrete extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'aula_lembrete';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Lembrete de aula';
    }

    public function descricao(): string
    {
        return 'Lembra alunos das aulas e agendamentos marcados para notificar.';
    }

    public function categoria(): string
    {
        return 'academico';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'curso' => 'Curso',
            'data' => 'Data da aula',
            'horario' => 'Horário de início',
            'professor' => 'Professor',
        ];
    }

    public function camposComuns(): array
    {
        return [
            'dias_antecedencia' => 'Avisar com antecedência de (dias)',
            'intervalo_repeticao' => 'Reenviar a cada (dias)',
            'max_repeticoes' => 'Máximo de envios por aula (vazio = ilimitado)',
            'horario_envio' => 'Horário de envio',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, lembramos da aula de {curso} no dia {data} às {horario}. Até lá!';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'curso' => 'Piano', 'data' => '12/01/2027', 'horario' => '14:00', 'professor' => 'Carlos'];
    }

    public function suportaIncremental(): bool
    {
        return true;
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $aulas = AulaTurma::query()
            ->with(['curso', 'turma.curso', 'professor.usuario'])
            ->where('notificar', true)
            ->where('status', '!=', 'cancelada')
            ->whereDate('data', '>=', Carbon::today())
            ->whereDate('data', '<=', Carbon::today()->addDays((int) $config->dias_antecedencia))
            ->when($alteradosDesde, fn ($q) => $q->where(fn ($q) => $q->where('created_at', '>', $alteradosDesde)->orWhere('updated_at', '>', $alteradosDesde)))
            ->get();

        foreach ($aulas as $aula) {
            $variaveis = [
                'curso' => (string) ($aula->curso?->nome ?? $aula->turma?->curso?->nome ?? '-'),
                'data' => self::data($aula->data),
                'horario' => self::hora($aula->hora_inicio),
                'professor' => (string) ($aula->professor?->usuario?->nome ?? ''),
            ];

            foreach ($this->destinatarios->alunosDaAula($aula) as $aluno) {
                yield Envio::sobre($aula, $this->destinatarios->doAluno($aluno, $this->publico($config)), [
                    ...$variaveis,
                    'aluno' => (string) ($aluno->usuario?->nome ?? ''),
                ]);
            }
        }
    }
}
