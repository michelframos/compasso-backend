<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Support\PlatformUsuarioRegras;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPlatformUsuariosUseCase
{
    public function execute(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = PlatformUsuarioRegras::query()->with('platformPerfil');

        if (filled($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('nome', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('nome')->paginate($perPage);
    }
}
