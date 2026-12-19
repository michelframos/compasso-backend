<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Eventos;

use App\Modules\Espetaculos\Models\Ensaio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

/** Contexto: alterado (bool) quando o ensaio já existia e mudou de data, horário ou local. */
class EnsaioAgendado extends TipoNotificacaoBase implements TipoEvento
{
    use ParticipantesApresentacao;

    public function chave(): string
    {
        return 'ensaio_agendado';
    }

    public function nome(): string
    {
        return 'Convocação para ensaio';
    }

    public function descricao(): string
    {
        return 'Convoca os participantes assim que um ensaio é marcado ou alterado.';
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
            'situacao' => 'marcado ou alterado',
            'espetaculo' => 'Espetáculo',
            'musica' => 'Música da apresentação',
            'data' => 'Data do ensaio',
            'horario' => 'Horário do ensaio',
            'local' => 'Local',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! Ensaio de "{musica}" ({espetaculo}) {situacao} para {data} às {horario}, no local: {local}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'situacao' => 'marcado', 'espetaculo' => 'Recital de Inverno', 'musica' => 'Clair de Lune', 'data' => '20/06/2027', 'horario' => '10:00', 'local' => 'Auditório'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Ensaio $referencia */
        $referencia->loadMissing('apresentacao.espetaculo');
        $apresentacao = $referencia->apresentacao;
        if (! $apresentacao) {
            return;
        }

        $variaveis = [
            'situacao' => ! empty($contexto['alterado']) ? 'alterado' : 'marcado',
            'espetaculo' => (string) $apresentacao->espetaculo?->titulo,
            'musica' => (string) $apresentacao->titulo_musica,
            'data' => self::data($referencia->data),
            'horario' => self::hora($referencia->hora_inicio),
            'local' => (string) ($referencia->local ?: $apresentacao->espetaculo?->local ?: '-'),
        ];

        foreach ($this->destinatarios->alunosPorIds($this->idsParticipantes($apresentacao)) as $aluno) {
            yield $this->paraAluno($config, $referencia, $aluno, $variaveis, permiteRepetir: true);
        }
    }
}
