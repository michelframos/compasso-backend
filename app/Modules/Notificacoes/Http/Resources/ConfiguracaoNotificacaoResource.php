<?php

namespace App\Modules\Notificacoes\Http\Resources;

use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ConfiguracaoNotificacao */
class ConfiguracaoNotificacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $catalogo = app(CatalogoTiposNotificacao::class);
        $tipo = $catalogo->tipo($this->chave_tipo);
        $motivoBloqueio = $tipo ? $catalogo->motivoBloqueio($tipo, $catalogo->instituicaoAtual()) : null;

        return [
            'id' => $this->id,
            'chave_tipo' => $this->chave_tipo,
            'nome' => $this->nome,
            'ativo' => (bool) $this->ativo,
            'publico' => $this->publico ?: ($tipo?->publicoPadrao() ?? []),
            'dias_antecedencia' => $this->dias_antecedencia,
            'intervalo_repeticao' => $this->intervalo_repeticao,
            'max_repeticoes' => $this->max_repeticoes,
            'horario_envio' => $this->horario_envio,
            'template_mensagem' => $this->template_mensagem,
            'parametros' => (object) ($this->parametros ?? []),
            'template_externo_nome' => $this->template_externo_nome,
            'template_idioma' => $this->template_idioma,
            'template_status' => $this->template_status,
            'ultimo_processamento' => $this->ultimo_processamento?->toIso8601String(),
            'envios_30_dias' => $this->whenCounted('notificacoesDisparadas'),
            'tipo' => $tipo ? [
                'nome' => $tipo->nome(),
                'categoria' => $tipo->categoria(),
                'gatilho' => $tipo->gatilho(),
                'disponivel' => $motivoBloqueio === null,
                'motivo_bloqueio' => $motivoBloqueio,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
