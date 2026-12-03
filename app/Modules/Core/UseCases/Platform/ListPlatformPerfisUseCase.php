<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPlatformPerfisUseCase
{
    public function execute(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = PlatformPerfil::query()->withCount('usuarios');

        if (filled($search)) {
            $query->where('nome', 'like', "%{$search}%");
        }

        return $query->orderBy('nome')->paginate($perPage);
    }
}
