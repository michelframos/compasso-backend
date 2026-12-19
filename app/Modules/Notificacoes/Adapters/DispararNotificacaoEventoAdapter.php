<?php

namespace App\Modules\Notificacoes\Adapters;

use App\Modules\Core\Contracts\DispararNotificacaoEventoPort;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Services\DisparoNotificacaoService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class DispararNotificacaoEventoAdapter implements DispararNotificacaoEventoPort
{
    public function __construct(
        private readonly CatalogoTiposNotificacao $catalogo,
        private readonly DisparoNotificacaoService $disparo,
    ) {}

    public function disparar(string $chaveTipo, Model $referencia, array $contexto = []): void
    {
        $idInstituicao = InstituicaoContext::id();
        if ($idInstituicao === null) {
            return;
        }

        DB::afterCommit(function () use ($chaveTipo, $referencia, $contexto, $idInstituicao): void {
            try {
                InstituicaoContext::runWith((int) $idInstituicao, null, fn () => $this->processar($chaveTipo, $referencia, $contexto));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    public function possuiAtiva(string $chaveTipo): bool
    {
        return ConfiguracaoNotificacao::query()->where('chave_tipo', $chaveTipo)->where('ativo', true)->exists();
    }

    /** @param  array<string, mixed>  $contexto */
    private function processar(string $chaveTipo, Model $referencia, array $contexto): void
    {
        $tipo = $this->catalogo->tipo($chaveTipo);
        if (! $tipo instanceof TipoEvento || ! $this->catalogo->disponivel($tipo, Instituicao::find(InstituicaoContext::id()))) {
            return;
        }

        $configs = ConfiguracaoNotificacao::query()->where('chave_tipo', $chaveTipo)->where('ativo', true)->get();
        if ($configs->isEmpty() || ! $this->disparo->whatsappConectado()) {
            return;
        }

        foreach ($configs as $config) {
            foreach ($tipo->montar($config, $referencia, $contexto) as $envio) {
                $this->disparo->disparar($config, $tipo, $envio);
            }
        }
    }
}
