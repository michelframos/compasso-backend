<?php

namespace App\Modules\Core\Repositories;

use App\Modules\Core\Contracts\FaqRepositoryInterface;
use App\Modules\Core\Models\Faq;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class FaqRepository implements FaqRepositoryInterface
{
    public function paginate(
        ?string $search = null,
        ?bool $ativo = null,
        bool $withTrashed = false,
        int $perPage = 15,
    ): LengthAwarePaginator {
        $query = $withTrashed ? Faq::withTrashed() : Faq::query();

        if (filled($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('pergunta', 'like', "%{$search}%")
                    ->orWhere('resposta', 'like', "%{$search}%");
            });
        }

        if ($ativo !== null) {
            $query->where('ativo', $ativo);
        }

        return $query->orderBy('ordem')->orderByDesc('id')->paginate($perPage);
    }

    public function findById(int|string $id, bool $withTrashed = false): Faq
    {
        $query = $withTrashed ? Faq::withTrashed() : Faq::query();

        return $query->findOrFail($id);
    }

    public function create(array $data): Faq
    {
        return Faq::create($data);
    }

    public function update(Faq $faq, array $data): Faq
    {
        $faq->update($data);

        return $faq->fresh();
    }

    public function delete(Faq $faq): void
    {
        $faq->delete();
    }

    public function ativosParaVitrine(): Collection
    {
        return Faq::query()->ativos()->get();
    }
}
