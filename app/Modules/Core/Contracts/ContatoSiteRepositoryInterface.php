<?php

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Models\ContatoSite;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ContatoSiteRepositoryInterface
{
    public function paginate(
        ?string $search = null,
        ?string $status = null,
        int $perPage = 15,
    ): LengthAwarePaginator;

    public function findById(int|string $id): ContatoSite;

    public function create(array $data): ContatoSite;

    public function update(ContatoSite $contato, array $data): ContatoSite;

    public function delete(ContatoSite $contato): void;

    public function contarNovos(): int;
}
