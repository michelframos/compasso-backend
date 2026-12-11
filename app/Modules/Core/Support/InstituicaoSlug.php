<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\Instituicao;
use Illuminate\Support\Str;

class InstituicaoSlug
{
    /**
     * Gera um slug único a partir do nome fantasia.
     * Em caso de colisão, acrescenta sufixo numérico (-2, -3, …).
     */
    public static function uniqueFromNome(string $nomeFantasia): string
    {
        $base = Str::slug($nomeFantasia);
        $base = $base !== '' ? Str::limit($base, 56, '') : 'escola';

        $slug = $base;
        $sufixo = 2;

        while (Instituicao::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$sufixo++;
        }

        return $slug;
    }
}
