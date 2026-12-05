<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class PaginaSite extends Model
{
    public const SLUG_TERMOS = 'termos';

    public const SLUG_PRIVACIDADE = 'privacidade';

    /** Páginas legais fixas do site (slug => título padrão). */
    public const PAGINAS = [
        self::SLUG_TERMOS => 'Termos de uso',
        self::SLUG_PRIVACIDADE => 'Política de privacidade',
    ];

    protected $table = 'paginas_site';

    protected $fillable = [
        'slug',
        'titulo',
        'conteudo',
    ];

    public function estaPublicada(): bool
    {
        return trim(strip_tags((string) $this->conteudo)) !== '';
    }
}
