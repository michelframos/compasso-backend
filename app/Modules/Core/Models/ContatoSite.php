<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContatoSite extends Model
{
    use SoftDeletes;

    public const STATUS_NOVO = 'novo';

    public const STATUS_LIDO = 'lido';

    public const STATUS_RESPONDIDO = 'respondido';

    public const STATUS = [
        self::STATUS_NOVO,
        self::STATUS_LIDO,
        self::STATUS_RESPONDIDO,
    ];

    protected $table = 'contatos_site';

    protected $fillable = [
        'nome',
        'email',
        'telefone',
        'escola',
        'mensagem',
        'status',
        'observacao_interna',
        'ip',
    ];
}
