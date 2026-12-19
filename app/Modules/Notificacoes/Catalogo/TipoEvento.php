<?php

namespace App\Modules\Notificacoes\Catalogo;

use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

/** Tipo disparado por um acontecimento do domínio, via DispararNotificacaoEventoPort. */
interface TipoEvento extends TipoNotificacao
{
    /**
     * @param  array<string, mixed>  $contexto
     * @return iterable<Envio>
     */
    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable;
}
