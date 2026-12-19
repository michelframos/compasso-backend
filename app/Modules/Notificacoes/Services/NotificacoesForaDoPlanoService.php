<?php

namespace App\Modules\Notificacoes\Services;

use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;

/** Notificações ativas da escola atual que deixariam de enviar se ela passasse para outro plano. */
class NotificacoesForaDoPlanoService
{
    public function __construct(
        private readonly CatalogoTiposNotificacao $catalogo,
    ) {}

    /** @return list<string> nomes das notificações */
    public function para(PlanoAssinatura $plano): array
    {
        $incluidas = array_map('strval', $plano->notificacoes ?? []);
        $modulos = array_map('strval', $plano->modulos ?? []);

        return ConfiguracaoNotificacao::query()
            ->where('ativo', true)
            ->orderBy('nome')
            ->get()
            ->filter(function (ConfiguracaoNotificacao $config) use ($incluidas, $modulos): bool {
                $tipo = $this->catalogo->tipo($config->chave_tipo);
                if (! $tipo) {
                    return false;
                }

                $modulo = $tipo->moduloRequerido();

                return ! in_array($tipo->chave(), $incluidas, true)
                    || ($modulo !== null && ! in_array($modulo, $modulos, true));
            })
            ->pluck('nome')
            ->values()
            ->all();
    }
}
