<?php

namespace App\Modules\Notificacoes\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\TipoNotificacao;

/** Tipos de notificação oferecidos, para a Plataforma escolher quais entram em cada plano. */
class PlatformTiposNotificacaoController extends Controller
{
    public function __construct(
        private readonly CatalogoTiposNotificacao $catalogo,
    ) {}

    /** GET /api/platform/notificacoes/tipos */
    public function index()
    {
        return response()->json(array_values(array_map(
            fn (TipoNotificacao $tipo) => [
                'chave' => $tipo->chave(),
                'nome' => $tipo->nome(),
                'descricao' => $tipo->descricao(),
                'categoria' => $tipo->categoria(),
                'modulo_requerido' => $tipo->moduloRequerido(),
                'nucleo' => $tipo->nucleo(),
            ],
            $this->catalogo->todos(),
        )));
    }
}
