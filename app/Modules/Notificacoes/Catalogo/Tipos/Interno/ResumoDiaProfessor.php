<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Interno;

use App\Models\AulaTurma;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class ResumoDiaProfessor extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'resumo_dia_professor';
    }

    public function nome(): string
    {
        return 'Agenda do dia do professor';
    }

    public function descricao(): string
    {
        return 'Envia a cada professor, no horário escolhido, a lista das aulas que ele tem no dia.';
    }

    public function categoria(): string
    {
        return 'interno';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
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
            'quantidade' => 'Quantidade de aulas no dia',
            'aulas' => 'Lista de horários e cursos',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Bom dia, {nome}! Hoje você tem {quantidade} aula(s): {aulas}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Carlos', 'quantidade' => '3', 'aulas' => '09:00 Piano; 14:00 Violão; 16:00 Teoria musical'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $aulas = AulaTurma::query()
            ->with(['curso', 'turma.curso', 'professor.usuario'])
            ->whereNotNull('id_professor')
            ->where('status', '!=', 'cancelada')
            ->whereDate('data', Carbon::today())
            ->orderBy('hora_inicio')
            ->get()
            ->groupBy('id_professor');

        foreach ($aulas as $doProfessor) {
            $professor = $doProfessor->first()->professor;
            if (! $professor) {
                continue;
            }

            $lista = $doProfessor
                ->map(fn ($aula) => self::hora($aula->hora_inicio).' '.($aula->curso?->nome ?? $aula->turma?->curso?->nome ?? 'Aula'))
                ->implode('; ');

            yield Envio::sobre($professor, $this->destinatarios->doProfessor($professor), [
                'quantidade' => (string) $doProfessor->count(),
                'aulas' => $lista,
            ], repeteDesde: Carbon::today());
        }
    }
}
