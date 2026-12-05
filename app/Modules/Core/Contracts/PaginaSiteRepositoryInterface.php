<?php

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Models\PaginaSite;
use Illuminate\Database\Eloquent\Collection;

interface PaginaSiteRepositoryInterface
{
    /**
     * Páginas legais fixas (cria as ausentes com o título padrão).
     *
     * @return Collection<int, PaginaSite>
     */
    public function all(): Collection;

    /**
     * Retorna a página pelo slug (cria com o título padrão se ainda não existir).
     */
    public function findBySlug(string $slug): PaginaSite;

    public function update(PaginaSite $pagina, array $data): PaginaSite;
}
