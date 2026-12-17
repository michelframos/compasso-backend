<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Eventos;

use App\Modules\Academico\Models\Matricula;
use App\Modules\Espetaculos\Models\Apresentacao;

/** Participantes de uma apresentação: alunos escalados nela e, se houver turma, as matrículas vigentes dela. */
trait ParticipantesApresentacao
{
    /** @return list<int> */
    private function idsParticipantes(Apresentacao $apresentacao): array
    {
        $ids = $apresentacao->alunos()->pluck('id_aluno')->all();

        if ($apresentacao->id_turma) {
            $ids = [...$ids, ...Matricula::query()->where('id_turma', $apresentacao->id_turma)->vigentes()->pluck('id_aluno')->all()];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
