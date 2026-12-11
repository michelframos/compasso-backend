<?php

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Models\Faq;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface FaqRepositoryInterface
{
    public function paginate(
        ?string $search = null,
        ?bool $ativo = null,
        bool $withTrashed = false,
        int $perPage = 15,
    ): LengthAwarePaginator;

    public function findById(int|string $id, bool $withTrashed = false): Faq;

    public function create(array $data): Faq;

    public function update(Faq $faq, array $data): Faq;

    public function delete(Faq $faq): void;

    /**
     * @return Collection<int, Faq>
     */
    public function ativosParaVitrine(): Collection;
}
