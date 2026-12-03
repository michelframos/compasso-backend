<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Cupom de desconto aplicável em novas assinaturas (checkout online e solicitação manual).
 */
class CupomAssinatura extends Model
{
    use SoftDeletes;

    public const TIPO_PERCENTUAL = 'percentual';

    public const TIPO_VALOR = 'valor';

    public const TIPOS = [self::TIPO_PERCENTUAL, self::TIPO_VALOR];

    public const SITUACAO_INATIVO = 'inativo';

    public const SITUACAO_AGENDADO = 'agendado';

    public const SITUACAO_EXPIRADO = 'expirado';

    public const SITUACAO_ESGOTADO = 'esgotado';

    public const SITUACAO_VIGENTE = 'vigente';

    protected $table = 'cupons_assinatura';

    protected $fillable = [
        'codigo',
        'tipo',
        'valor',
        'inicia_em',
        'expira_em',
        'max_usos',
        'duracao_meses',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'inicia_em' => 'date',
            'expira_em' => 'date',
            'max_usos' => 'integer',
            'duracao_meses' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    public static function normalizarCodigo(string $codigo): string
    {
        return mb_strtoupper(trim($codigo));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePorCodigo(Builder $query, string $codigo): Builder
    {
        return $query->where('codigo', self::normalizarCodigo($codigo));
    }

    public function usos(): HasMany
    {
        return $this->hasMany(CupomAssinaturaUso::class, 'id_cupom');
    }

    public function esgotado(?int $usos = null): bool
    {
        if ($this->max_usos === null) {
            return false;
        }

        return ($usos ?? $this->usos()->count()) >= $this->max_usos;
    }

    public function situacao(?Carbon $hoje = null, ?int $usos = null): string
    {
        $hoje ??= now();

        return match (true) {
            ! $this->ativo => self::SITUACAO_INATIVO,
            $this->inicia_em->gt($hoje->copy()->startOfDay()) => self::SITUACAO_AGENDADO,
            $this->expira_em->lt($hoje->copy()->startOfDay()) => self::SITUACAO_EXPIRADO,
            $this->esgotado($usos) => self::SITUACAO_ESGOTADO,
            default => self::SITUACAO_VIGENTE,
        };
    }

    /**
     * Desconto em reais sobre o preço informado (nunca maior que o preço).
     */
    public function calcularDesconto(float $preco): float
    {
        $desconto = $this->tipo === self::TIPO_PERCENTUAL
            ? round($preco * (float) $this->valor / 100, 2)
            : (float) $this->valor;

        return round(min(max($desconto, 0), $preco), 2);
    }
}
