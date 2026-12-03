<?php

namespace App\Modules\Core\Repositories;

use App\Modules\Core\Contracts\CupomAssinaturaRepositoryInterface;
use App\Modules\Core\Models\CupomAssinatura;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CupomAssinaturaRepository implements CupomAssinaturaRepositoryInterface
{
    public function paginate(
        ?string $search = null,
        ?bool $ativo = null,
        ?string $tipo = null,
        bool $withTrashed = false,
        int $perPage = 15,
    ): LengthAwarePaginator {
        $query = ($withTrashed ? CupomAssinatura::withTrashed() : CupomAssinatura::query())
            ->withCount('usos');

        if (filled($search)) {
            $query->where('codigo', 'like', '%'.$search.'%');
        }

        if ($ativo !== null) {
            $query->where('ativo', $ativo);
        }

        if (filled($tipo)) {
            $query->where('tipo', $tipo);
        }

        return $query->orderByDesc('id')->paginate(min(max($perPage, 1), 100));
    }

    public function findById(int|string $id, bool $withTrashed = false): CupomAssinatura
    {
        $query = $withTrashed ? CupomAssinatura::withTrashed() : CupomAssinatura::query();

        return $query->withCount('usos')->findOrFail($id);
    }

    public function create(array $data): CupomAssinatura
    {
        return CupomAssinatura::create($data)->loadCount('usos');
    }

    public function update(CupomAssinatura $cupom, array $data): CupomAssinatura
    {
        $cupom->update($data);

        return $cupom->fresh()->loadCount('usos');
    }

    public function delete(CupomAssinatura $cupom): void
    {
        $cupom->delete();
    }
}
