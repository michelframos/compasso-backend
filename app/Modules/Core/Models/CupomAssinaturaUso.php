<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uso de um cupom por uma escola (no máximo um por cupom/escola).
 */
class CupomAssinaturaUso extends Model
{
    protected $table = 'cupons_assinatura_usos';

    protected $fillable = [
        'id_cupom',
        'id_instituicao',
        'id_assinatura_cobranca',
        'id_solicitacao',
        'valor_desconto',
    ];

    protected function casts(): array
    {
        return [
            'valor_desconto' => 'decimal:2',
        ];
    }

    public function cupom(): BelongsTo
    {
        return $this->belongsTo(CupomAssinatura::class, 'id_cupom');
    }

    public function instituicao(): BelongsTo
    {
        return $this->belongsTo(Instituicao::class, 'id_instituicao');
    }
}
