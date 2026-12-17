<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Eventos;

use App\Modules\Espetaculos\Models\Espetaculo;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class ApresentacaoLembrete extends TipoNotificacaoBase implements TipoAgendado
{
    use ParticipantesApresentacao;

    public function chave(): string
    {
        return 'apresentacao_lembrete';
    }

    public function nome(): string
    {
        return 'Lembrete de apresentação';
    }

    public function descricao(): string
    {
        return 'Lembra alunos e famílias da data, horário e local do espetáculo em que vão se apresentar.';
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
            'data' => 'Data do evento',
            'horario' => 'Horário do evento',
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
        return 'Olá {nome}! {aluno} se apresenta no espetáculo "{espetaculo}" em {data} às {horario}, no local: {local}. Contamos com vocês!';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'espetaculo' => 'Recital de Inverno', 'data' => '28/06/2027', 'horario' => '19:00', 'local' => 'Teatro Municipal'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $espetaculos = Espetaculo::query()
            ->with('apresentacoes')
            ->where('status', '!=', 'cancelado')
            ->whereDate('data_evento', '>=', Carbon::today())
            ->whereDate('data_evento', '<=', Carbon::today()->addDays((int) $config->dias_antecedencia))
            ->get();

        foreach ($espetaculos as $espetaculo) {
            $variaveis = [
                'espetaculo' => (string) $espetaculo->titulo,
                'data' => self::data($espetaculo->data_evento),
                'horario' => self::hora($espetaculo->hora_evento),
                'local' => (string) ($espetaculo->local ?: '-'),
            ];

            $ids = $espetaculo->apresentacoes->flatMap(fn ($apresentacao) => $this->idsParticipantes($apresentacao));

            foreach ($this->destinatarios->alunosPorIds($ids) as $aluno) {
                yield $this->paraAluno($config, $espetaculo, $aluno, $variaveis);
            }
        }
    }
}
