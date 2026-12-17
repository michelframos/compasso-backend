<?php

namespace App\Modules\Notificacoes\Services;

use App\Modules\Academico\Models\AulaTurma;
use App\Modules\Academico\Models\Matricula;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\InstituicaoUsuario;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Core\Support\NumeroWhatsapp;
use App\Modules\Notificacoes\Catalogo\Destinatario;
use App\Modules\Notificacoes\Catalogo\TipoNotificacao;
use App\Modules\Pessoas\Models\Aluno;
use App\Modules\Pessoas\Models\Professor;
use Illuminate\Support\Collection;

/** Resolve quem recebe uma notificação e por qual número de WhatsApp. */
class DestinatariosNotificacaoService
{
    /**
     * Aluno sem WhatsApp é avisado pelos responsáveis; aluno sem responsável recebe mesmo quando o público é "responsáveis".
     *
     * @param  list<string>  $publico
     * @return list<Destinatario>
     */
    public function doAluno(?Aluno $aluno, array $publico): array
    {
        if (! $aluno) {
            return [];
        }

        $aluno->loadMissing(['usuario', 'responsaveis.usuario']);

        $proprio = $this->doUsuario($aluno->usuario);
        $responsaveis = $this->unicos(
            $aluno->responsaveis->flatMap(fn ($responsavel) => $this->doUsuario($responsavel->usuario))->all()
        );

        $querAluno = in_array(TipoNotificacao::PUBLICO_ALUNO, $publico, true);
        $querResponsaveis = in_array(TipoNotificacao::PUBLICO_RESPONSAVEIS, $publico, true);

        $lista = match (true) {
            $querAluno && $querResponsaveis => [...$proprio, ...$responsaveis],
            $querResponsaveis => $responsaveis ?: $proprio,
            $querAluno => $proprio ?: $responsaveis,
            default => [],
        };

        return $this->unicos($lista);
    }

    /**
     * @param  iterable<Aluno>  $alunos
     * @param  list<string>  $publico
     * @return list<Destinatario>
     */
    public function dosAlunos(iterable $alunos, array $publico): array
    {
        $lista = [];
        foreach ($alunos as $aluno) {
            array_push($lista, ...$this->doAluno($aluno, $publico));
        }

        return $this->unicos($lista);
    }

    /**
     * Alunos com matrícula vigente na turma.
     *
     * @return Collection<int, Aluno>
     */
    public function alunosDaTurma(?int $idTurma): Collection
    {
        if (! $idTurma) {
            return collect();
        }

        $ids = Matricula::query()->where('id_turma', $idTurma)->vigentes()->distinct()->pluck('id_aluno');

        return Aluno::query()->whereIn('id', $ids)->with(['usuario', 'responsaveis.usuario'])->get();
    }

    /**
     * @param  iterable<int>  $ids
     * @return Collection<int, Aluno>
     */
    public function alunosPorIds(iterable $ids): Collection
    {
        $ids = collect($ids)->filter()->unique()->values();

        return $ids->isEmpty()
            ? collect()
            : Aluno::query()->whereIn('id', $ids)->with(['usuario', 'responsaveis.usuario'])->get();
    }

    /** @return Collection<int, Aluno> */
    public function alunosDaAula(AulaTurma $aula): Collection
    {
        if ($aula->id_aluno_especifico) {
            return Aluno::query()->whereKey($aula->id_aluno_especifico)->with(['usuario', 'responsaveis.usuario'])->get();
        }

        return $this->alunosDaTurma($aula->id_turma);
    }

    /** @return list<Destinatario> */
    public function doUsuario(?User $usuario): array
    {
        if (! $usuario) {
            return [];
        }

        $numero = NumeroWhatsapp::formatar($usuario->whatsapp ?: $usuario->telefone);

        return $numero ? [new Destinatario((string) $usuario->nome, $numero)] : [];
    }

    /** @return list<Destinatario> */
    public function doProfessor(?Professor $professor): array
    {
        return $professor ? $this->doUsuario($professor->usuario) : [];
    }

    /** @return list<Destinatario> */
    public function doContato(?string $nome, ?string $telefone): array
    {
        $numero = NumeroWhatsapp::formatar($telefone);

        return $numero ? [new Destinatario((string) ($nome ?: 'Cliente'), $numero)] : [];
    }

    /**
     * Admins e secretaria ativos da instituição corrente.
     *
     * @return list<Destinatario>
     */
    public function gestores(): array
    {
        $instituicao = Instituicao::find(InstituicaoContext::id());
        if (! $instituicao) {
            return [];
        }

        $usuarios = $instituicao->usuarios()
            ->wherePivotIn('role', ['admin', 'secretaria'])
            ->wherePivot('status', InstituicaoUsuario::STATUS_ATIVO)
            ->get();

        return $this->unicos($usuarios->flatMap(fn (User $usuario) => $this->doUsuario($usuario))->all());
    }

    /**
     * @param  list<Destinatario>  $destinatarios
     * @return list<Destinatario>
     */
    public function unicos(array $destinatarios): array
    {
        $porNumero = [];
        foreach ($destinatarios as $destinatario) {
            $porNumero[$destinatario->numero] ??= $destinatario;
        }

        return array_values($porNumero);
    }
}
