<?php

namespace App\Modules\Notificacoes\Models;

use App\Modules\Core\Models\Concerns\PertenceAInstituicao;
use Illuminate\Database\Eloquent\Model;

class ConfiguracaoWhatsapp extends Model
{
    use PertenceAInstituicao;

    /** whatsapp-api-unofficial (Evolution API). A API oficial da Meta entrará como outro provedor. */
    public const PROVEDOR_EVOLUTION = 'evolution';

    protected $table = 'configuracoes_whatsapp';

    protected $fillable = [
        'id_instituicao',
        'provedor',
        'instance_name',
        'status',
    ];

    protected $attributes = [
        'provedor' => self::PROVEDOR_EVOLUTION,
    ];

    /** Definido pelo servidor: o cliente nunca escolhe o nome, senão uma escola poderia usar a instância de outra. */
    public static function nomeInstancia(int $idInstituicao): string
    {
        return 'escola-'.$idInstituicao;
    }
}
