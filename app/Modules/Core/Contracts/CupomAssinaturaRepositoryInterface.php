<?php

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Models\CupomAssinatura;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CupomAssinaturaRepositoryInterface
{
    public function paginate(
        ?string $search = null,
        ?bool $ativo = null,
        ?string $tipo = null,
        bool $withTrashed = false,
        int $perPage = 15,
    ): LengthAwarePaginator;

    public function findById(int|string $id, bool $withTrashed = false): CupomAssinatura;

    public function create(array $data): CupomAssinatura;

    public function update(CupomAssinatura $cupom, array $data): CupomAssinatura;

    public function delete(CupomAssinatura $cupom): void;
}
