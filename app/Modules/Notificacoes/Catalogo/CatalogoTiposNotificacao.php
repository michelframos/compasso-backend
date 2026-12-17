<?php

namespace App\Modules\Notificacoes\Catalogo;

use App\Modules\Core\Contracts\PlanoEntitlementResolverInterface;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use Illuminate\Contracts\Container\Container;

/** Todos os tipos de notificação que o Compasso oferece na Central de Notificações. */
class CatalogoTiposNotificacao
{
    /** Mesmos rótulos usados no painel (frontend/src/modules/notificacoes/lib/rotulos.ts). */
    public const ROTULOS_CATEGORIA = [
        'financeiro' => 'Financeiro',
        'academico' => 'Acadêmico',
        'comercial' => 'Comercial e relacionamento',
        'eventos' => 'Espetáculos e bilheteria',
        'instrumentos' => 'Instrumentos',
        'interno' => 'Equipe da escola',
    ];

    /** @var array<string, TipoNotificacao>|null */
    private ?array $tipos = null;

    /** @param  list<class-string<TipoNotificacao>>  $classes */
    public function __construct(
        private readonly Container $container,
        private readonly PlanoEntitlementResolverInterface $entitlements,
        private readonly array $classes,
    ) {}

    /** @return array<string, TipoNotificacao> */
    public function todos(): array
    {
        if ($this->tipos === null) {
            $this->tipos = [];
            foreach ($this->classes as $classe) {
                $tipo = $this->container->make($classe);
                $this->tipos[$tipo->chave()] = $tipo;
            }
        }

        return $this->tipos;
    }

    public function tipo(string $chave): ?TipoNotificacao
    {
        return $this->todos()[$chave] ?? null;
    }

    /**
     * Resumo dos tipos que um plano realmente entrega (incluídos e com o módulo exigido), na ordem das categorias.
     *
     * @param  list<string>  $chaves
     * @param  list<string>  $modulos
     * @return list<array{chave: string, nome: string, categoria: string, categoria_rotulo: string}>
     */
    public function resumoDe(array $chaves, array $modulos): array
    {
        $ordem = array_flip(array_keys(self::ROTULOS_CATEGORIA));

        return collect($this->todos())
            ->filter(fn (TipoNotificacao $tipo) => in_array($tipo->chave(), $chaves, true)
                && ($tipo->moduloRequerido() === null || in_array($tipo->moduloRequerido(), $modulos, true)))
            ->sortBy(fn (TipoNotificacao $tipo) => $ordem[$tipo->categoria()] ?? PHP_INT_MAX)
            ->map(fn (TipoNotificacao $tipo) => [
                'chave' => $tipo->chave(),
                'nome' => $tipo->nome(),
                'categoria' => $tipo->categoria(),
                'categoria_rotulo' => self::ROTULOS_CATEGORIA[$tipo->categoria()] ?? $tipo->categoria(),
            ])
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function chaves(): array
    {
        return array_keys($this->todos());
    }

    /** @return array<string, TipoAgendado> */
    public function agendados(): array
    {
        return array_filter($this->todos(), fn (TipoNotificacao $tipo) => $tipo instanceof TipoAgendado);
    }

    /**
     * Tipos incluídos no plano da escola e cujo módulo exigido está liberado.
     *
     * @return array<string, TipoNotificacao>
     */
    public function disponiveisPara(?Instituicao $instituicao): array
    {
        if (! $instituicao) {
            return $this->todos();
        }

        return array_filter(
            $this->todos(),
            fn (TipoNotificacao $tipo) => $this->motivoBloqueio($tipo, $instituicao) === null,
        );
    }

    /** Por que o tipo não está disponível para a escola (null = disponível). */
    public function motivoBloqueio(TipoNotificacao $tipo, ?Instituicao $instituicao): ?string
    {
        if (! $instituicao) {
            return null;
        }

        $permitidas = $this->entitlements->notificacoesPermitidas($instituicao);
        if ($permitidas !== null && ! in_array($tipo->chave(), $permitidas, true)) {
            return 'Não incluída no seu plano';
        }

        $modulo = $tipo->moduloRequerido();
        if ($modulo !== null && ! $this->entitlements->permiteModulo($instituicao, $modulo)) {
            return 'Requer o módulo '.($this->entitlements->labelFor($modulo) ?? $modulo);
        }

        return null;
    }

    public function instituicaoAtual(): ?Instituicao
    {
        return InstituicaoContext::instituicao() ?? Instituicao::find(InstituicaoContext::id());
    }

    public function disponivel(TipoNotificacao $tipo, ?Instituicao $instituicao): bool
    {
        return array_key_exists($tipo->chave(), $this->disponiveisPara($instituicao));
    }

    /** @return array<string, TipoNotificacao> */
    public function disponiveisNaInstituicaoAtual(): array
    {
        return $this->disponiveisPara($this->instituicaoAtual());
    }
}
