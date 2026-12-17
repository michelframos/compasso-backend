<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\SugestaoProgressao;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

/** O professor sempre pode ser avisado; o aluno e os responsáveis só quando a progressão é aprovada. */
class ProgressaoDecidida extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'progressao_decidida';
    }

    public function nome(): string
    {
        return 'Mudança de nível';
    }

    public function descricao(): string
    {
        return 'Avisa a decisão sobre a sugestão de progressão: o professor sempre, e o aluno quando aprovada.';
    }

    public function categoria(): string
    {
        return 'academico';
    }

    public function moduloRequerido(): ?string
    {
        return 'progressao';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_ALUNO, self::PUBLICO_RESPONSAVEIS, self::PUBLICO_PROFESSOR];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_ALUNO, self::PUBLICO_PROFESSOR];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'nivel_atual' => 'Nível atual',
            'nivel_novo' => 'Nível sugerido',
            'resultado' => 'aprovada ou rejeitada',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! A progressão de {aluno} do nível {nivel_atual} para {nivel_novo} foi {resultado}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'nivel_atual' => 'Iniciante', 'nivel_novo' => 'Intermediário', 'resultado' => 'aprovada'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var SugestaoProgressao $referencia */
        $referencia->loadMissing(['matricula.aluno.usuario', 'matricula.aluno.responsaveis.usuario', 'nivelAtual', 'nivelSugerido', 'professor.usuario']);

        $aprovada = $referencia->status === SugestaoProgressao::STATUS_APROVADA;
        $aluno = $referencia->matricula?->aluno;
        $publico = $this->publico($config);
        $variaveis = [
            'aluno' => (string) ($aluno?->usuario?->nome ?? ''),
            'nivel_atual' => (string) ($referencia->nivelAtual?->nome ?? ''),
            'nivel_novo' => (string) ($referencia->nivelSugerido?->nome ?? ''),
            'resultado' => $aprovada ? 'aprovada' : 'rejeitada',
        ];

        $destinatarios = in_array(self::PUBLICO_PROFESSOR, $publico, true) ? $this->destinatarios->doProfessor($referencia->professor) : [];
        if ($aprovada) {
            array_push($destinatarios, ...$this->destinatarios->doAluno($aluno, $publico));
        }

        return [Envio::sobre($referencia, $this->destinatarios->unicos($destinatarios), $variaveis)];
    }
}
