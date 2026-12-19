<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Comercial;

use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Pessoas\Models\Aluno;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Só alunos com matrícula vigente; nascidos em 29/02 são lembrados em 28/02 nos anos não bissextos. */
class Aniversario extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'aniversario';
    }

    public function nome(): string
    {
        return 'Aniversário do aluno';
    }

    public function descricao(): string
    {
        return 'Parabeniza os alunos ativos no dia do aniversário.';
    }

    public function categoria(): string
    {
        return 'comercial';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function categoriaMeta(): string
    {
        return self::META_MARKETING;
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'escola' => 'Nome da escola',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Feliz aniversário, {aluno}! Toda a equipe da {escola} deseja um dia cheio de música e alegria.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'escola' => 'Escola de Música Compasso'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $hoje = Carbon::today();
        $incluirBissexto = $hoje->month === 2 && $hoje->day === 28 && ! $hoje->isLeapYear();
        $escola = (string) Instituicao::find(InstituicaoContext::id())?->nome;

        $alunos = Aluno::query()
            ->with(['usuario', 'responsaveis.usuario'])
            ->whereHas('matriculas', fn ($query) => $query->vigentes())
            ->whereHas('usuario', fn ($query) => $query
                ->whereMonth('data_aniversario', $hoje->month)
                ->where(fn ($query) => $query
                    ->whereDay('data_aniversario', $hoje->day)
                    ->when($incluirBissexto, fn ($query) => $query->orWhereDay('data_aniversario', 29))))
            ->get();

        foreach ($alunos as $aluno) {
            yield $this->paraAluno($config, $aluno, $aluno, ['escola' => $escola], repeteDesde: $hoje->copy()->startOfYear());
        }
    }
}
