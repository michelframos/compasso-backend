<?php

namespace App\Modules\Notificacoes\Models;

use App\Modules\Core\Models\Concerns\PertenceAInstituicao;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Uma notificação incluída pela escola na Central, a partir de um tipo do catálogo (chave_tipo). */
class ConfiguracaoNotificacao extends Model
{
    use PertenceAInstituicao;
    use SoftDeletes;

    public const TEMPLATE_NAO_APLICAVEL = 'nao_aplicavel';

    protected $table = 'configuracoes_notificacoes';

    protected $fillable = [
        'id_instituicao',
        'chave_tipo',
        'nome',
        'ativo',
        'dias_antecedencia',
        'intervalo_repeticao',
        'max_repeticoes',
        'template_mensagem',
        'parametros',
        'publico',
        'template_externo_nome',
        'template_idioma',
        'template_status',
        'horario_envio',
        'ultimo_processamento',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'dias_antecedencia' => 'integer',
        'intervalo_repeticao' => 'integer',
        'max_repeticoes' => 'integer',
        'parametros' => 'array',
        'publico' => 'array',
        'ultimo_processamento' => 'datetime',
    ];

    public function notificacoesDisparadas()
    {
        return $this->hasMany(NotificacaoDisparada::class, 'configuracao_notificacao_id');
    }

    protected function horarioEnvio(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Carbon::parse($value)->format('H:i') : null,
        );
    }
}
