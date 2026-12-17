<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Financeiro;

use App\Models\Matricula;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * O contrato não tem data de fim: o fim da matrícula é o último vencimento de mensalidade dela
 * ou, sem mensalidades, a data de término da turma.
 */
class FimMatricula extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'fim_matricula';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Fim de contrato ou matrícula';
    }

    public function descricao(): string
    {
        return 'Avisa que o período contratado está terminando, abrindo a conversa sobre renovação.';
    }

    public function categoria(): string
    {
        return 'financeiro';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_RESPONSAVEIS];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'curso' => 'Curso',
            'data_fim' => 'Data de término',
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
        return 'Olá {nome}! O período de {curso} de {aluno} termina em {data_fim}. Vamos conversar sobre a renovação?';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'curso' => 'Piano', 'data_fim' => '31/01/2027'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $alvo = Carbon::today()->addDays((int) $config->dias_antecedencia);

        $matriculas = Matricula::query()
            ->vigentes()
            ->with(['aluno.usuario', 'aluno.responsaveis.usuario', 'turma.curso', 'curso'])
            ->withMax('contas', 'data_vencimento')
            ->get();

        foreach ($matriculas as $matricula) {
            $fim = $matricula->contas_max_data_vencimento ?? $matricula->turma?->data_fim;
            if (! $fim || ! Carbon::parse($fim)->isSameDay($alvo)) {
                continue;
            }

            yield Envio::sobre($matricula, $this->destinatarios->doAluno($matricula->aluno, $this->publico($config)), [
                'aluno' => (string) ($matricula->aluno?->usuario?->nome ?? ''),
                'curso' => (string) ($matricula->turma?->curso?->nome ?? $matricula->curso?->nome ?? ''),
                'data_fim' => self::data($fim),
            ]);
        }
    }
}
