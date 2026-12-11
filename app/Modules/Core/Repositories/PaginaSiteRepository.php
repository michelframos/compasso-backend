<?php

namespace App\Modules\Core\Repositories;

use App\Modules\Core\Contracts\PaginaSiteRepositoryInterface;
use App\Modules\Core\Models\PaginaSite;
use Illuminate\Database\Eloquent\Collection;

class PaginaSiteRepository implements PaginaSiteRepositoryInterface
{
    public function all(): Collection
    {
        foreach (PaginaSite::PAGINAS as $slug => $titulo) {
            PaginaSite::query()->firstOrCreate(['slug' => $slug], ['titulo' => $titulo]);
        }

        return PaginaSite::query()
            ->whereIn('slug', array_keys(PaginaSite::PAGINAS))
            ->orderBy('id')
            ->get();
    }

    public function findBySlug(string $slug): PaginaSite
    {
        abort_unless(array_key_exists($slug, PaginaSite::PAGINAS), 404);

        return PaginaSite::query()->firstOrCreate(
            ['slug' => $slug],
            ['titulo' => PaginaSite::PAGINAS[$slug]],
        );
    }

    public function update(PaginaSite $pagina, array $data): PaginaSite
    {
        $pagina->update($data);

        return $pagina->fresh();
    }
}
