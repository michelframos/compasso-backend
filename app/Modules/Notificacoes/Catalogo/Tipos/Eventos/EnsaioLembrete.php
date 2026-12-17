<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Eventos;

use App\Modules\Espetaculos\Models\Ensaio;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class EnsaioLembrete extends TipoNotificacaoBase implements TipoAgendado
{
    use ParticipantesApresentacao;

    public function chave(): string
    {
        return 'ensaio_lembrete';
    }

    public function nome(): string
    {
        return 'Lembrete de ensaio';
    }

    public function descricao(): string
    {
        return 'Lembra os participantes (e o professor, se escolhido) dos ensaios marcados.';
    }

    public function categoria(): string
    {
        return 'eventos';
    }

    public function moduloRequerido(): ?string
    {
        return 'espetaculos';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_ALUNO, self::PUBLICO_RESPONSAVEIS, self::PUBLICO_PROFESSOR];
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
            'espetaculo' => 'Espetáculo',
            'musica' => 'Música da apresentação',
            'data' => 'Data do ensaio',
            'horario' => 'Horário do ensaio',
            'local' => 'Local',
        ];
    }

    public function camposComuns(): array
    {
        return [
            'dias_antecedencia' => 'Avisar com antecedência de (dias)',
            'horario_envio' => 'Horário de envio',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! Lembrete do ensaio de "{musica}" ({espetaculo}) em {data} às {horario}, no local: {local}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'espetaculo' => 'Recital de Inverno', 'musica' => 'Clair de Lune', 'data' => '20/06/2027', 'horario' => '10:00', 'local' => 'Auditório'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $ensaios = Ensaio::query()
            ->with(['apresentacao.espetaculo', 'professor.usuario'])
            ->whereDate('data', '>=', Carbon::today())
            ->whereDate('data', '<=', Carbon::today()->addDays((int) $config->dias_antecedencia))
            ->get();

        $publico = $this->publico($config);

        foreach ($ensaios as $ensaio) {
            $apresentacao = $ensaio->apresentacao;
            if (! $apresentacao || $apresentacao->espetaculo?->status === 'cancelado') {
                continue;
            }

            $variaveis = [
                'espetaculo' => (string) $apresentacao->espetaculo?->titulo,
                'musica' => (string) $apresentacao->titulo_musica,
                'data' => self::data($ensaio->data),
                'horario' => self::hora($ensaio->hora_inicio),
                'local' => (string) ($ensaio->local ?: $apresentacao->espetaculo?->local ?: '-'),
            ];

            foreach ($this->destinatarios->alunosPorIds($this->idsParticipantes($apresentacao)) as $aluno) {
                yield $this->paraAluno($config, $ensaio, $aluno, $variaveis);
            }

            if (in_array(self::PUBLICO_PROFESSOR, $publico, true)) {
                yield Envio::sobre($ensaio, $this->destinatarios->doProfessor($ensaio->professor), [...$variaveis, 'aluno' => '']);
            }
        }
    }
}
