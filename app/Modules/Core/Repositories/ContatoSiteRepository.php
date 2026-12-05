<?php

namespace App\Modules\Core\Repositories;

use App\Modules\Core\Contracts\ContatoSiteRepositoryInterface;
use App\Modules\Core\Models\ContatoSite;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContatoSiteRepository implements ContatoSiteRepositoryInterface
{
    public function paginate(
        ?string $search = null,
        ?string $status = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        $query = ContatoSite::query();

        if (filled($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('nome', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('escola', 'like', "%{$search}%")
                    ->orWhere('mensagem', 'like', "%{$search}%");
            });
        }

        if (filled($status) && in_array($status, ContatoSite::STATUS, true)) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);
    }

    public function findById(int|string $id): ContatoSite
    {
        return ContatoSite::query()->findOrFail($id);
    }

    public function create(array $data): ContatoSite
    {
        return ContatoSite::create($data);
    }

    public function update(ContatoSite $contato, array $data): ContatoSite
    {
        $contato->update($data);

        return $contato->fresh();
    }

    public function delete(ContatoSite $contato): void
    {
        $contato->delete();
    }

    public function contarNovos(): int
    {
        return ContatoSite::query()->where('status', ContatoSite::STATUS_NOVO)->count();
    }
}
