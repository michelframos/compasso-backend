<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\AulaPresenca;
use App\Modules\Academico\Models\Matricula;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Pessoas\Models\Aluno;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Uma mensagem por sequência de faltas: a referência é a primeira falta da sequência atual,
 * então novas faltas na mesma sequência não geram nova mensagem.
 */
class FaltasConsecutivas extends TipoNotificacaoBase implements TipoAgendado
{
    private const JANELA_DIAS = 120;

    public function chave(): string
    {
        return 'faltas_consecutivas';
    }

    public function nome(): string
    {
        return 'Faltas consecutivas';
    }

    public function descricao(): string
    {
        return 'Procura o aluno (ou responsável) depois de uma sequência de faltas, sinal comum de desistência.';
    }

    public function categoria(): string
    {
        return 'academico';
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
            'quantidade_faltas' => 'Quantidade de faltas seguidas',
        ];
    }

    public function parametros(): array
    {
        return [
            ['chave' => 'quantidade_faltas', 'rotulo' => 'Avisar a partir de quantas faltas seguidas', 'tipo' => 'inteiro', 'padrao' => 3, 'min' => 2],
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, sentimos falta de {aluno} nas últimas {quantidade_faltas} aulas. Está tudo bem? Conte com a gente!';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'quantidade_faltas' => '3'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $minimo = max(2, (int) $this->parametro($config, 'quantidade_faltas'));

        $idsAlunos = Matricula::query()->vigentes()->distinct()->pluck('id_aluno');
        if ($idsAlunos->isEmpty()) {
            return;
        }

        $presencasPorAluno = AulaPresenca::query()
            ->join('aulas_turmas', 'aulas_turmas.id', '=', 'aulas_presencas.id_aula_turma')
            ->whereIn('aulas_presencas.id_aluno', $idsAlunos)
            ->whereNull('aulas_turmas.deleted_at')
            ->whereDate('aulas_turmas.data', '>=', Carbon::today()->subDays(self::JANELA_DIAS))
            ->whereDate('aulas_turmas.data', '<=', Carbon::today())
            ->orderByDesc('aulas_turmas.data')
            ->orderByDesc('aulas_turmas.hora_inicio')
            ->select(['aulas_presencas.id', 'aulas_presencas.id_aluno', 'aulas_presencas.status'])
            ->get()
            ->groupBy('id_aluno');

        foreach ($presencasPorAluno as $idAluno => $presencas) {
            $sequencia = $presencas->takeWhile(fn ($presenca) => $presenca->status === 'ausente');
            if ($sequencia->count() < $minimo) {
                continue;
            }

            $aluno = Aluno::query()->with(['usuario', 'responsaveis.usuario'])->find($idAluno);
            if (! $aluno) {
                continue;
            }

            yield new Envio(AulaPresenca::class, (int) $sequencia->last()->id, $this->destinatarios->doAluno($aluno, $this->publico($config)), [
                'aluno' => (string) ($aluno->usuario?->nome ?? ''),
                'quantidade_faltas' => (string) $sequencia->count(),
            ]);
        }
    }
}
