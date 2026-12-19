<?php

namespace App\Modules\Notificacoes\Catalogo;

use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\CarbonInterface;

/** Tipo verificado diariamente pelo ProcessarNotificacoesAgendadas a partir do horário de envio. */
interface TipoAgendado extends TipoNotificacao
{
    /**
     * @param  CarbonInterface|null  $alteradosDesde  preenchido nas rodadas incrementais do mesmo dia
     * @return iterable<Envio>
     */
    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable;

    /** Se o tipo pode ser reprocessado ao longo do dia para pegar registros criados ou alterados depois do lote diário. */
    public function suportaIncremental(): bool;
}
