<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Contracts\PlanoEntitlementResolverInterface;
use App\Modules\Core\Models\Instituicao;

class PlanoEntitlementResolver implements PlanoEntitlementResolverInterface
{
    public function __construct(
        private readonly PlatformSettings $settings,
        private readonly InstituicaoSubscriptionGuard $subscriptionGuard,
    ) {}

    /**
     * @return list<string>
     */
    public function catalogKeys(): array
    {
        return array_keys(config('platform.modulos_app', []));
    }

    /**
     * @return array<string, array{label: string, descricao: string, desativavel?: bool}>
     */
    public function catalog(): array
    {
        /** @var array<string, array{label: string, descricao: string, desativavel?: bool}> */
        return config('platform.modulos_app', []);
    }

    /**
     * @return list<string>
     */
    public function modulosDesativaveis(): array
    {
        return array_keys(array_filter($this->catalog(), fn (array $meta) => (bool) ($meta['desativavel'] ?? false)));
    }

    public function labelFor(string $key): ?string
    {
        $catalog = $this->catalog();

        return $catalog[$key]['label'] ?? null;
    }

    /**
     * @return array{modulos: list<string>, modulos_contratados: list<string>, limite_alunos: int|null, em_trial: bool}
     */
    public function resolve(Instituicao $instituicao): array
    {
        $direitos = $this->resolveContratados($instituicao);
        $desligados = array_intersect($this->normalizeModulos($instituicao->modulos_desativados), $this->modulosDesativaveis());

        return [
            'modulos' => array_values(array_diff($direitos['modulos_contratados'], $desligados)),
            ...$direitos,
        ];
    }

    /**
     * @return array{modulos_contratados: list<string>, limite_alunos: int|null, em_trial: bool}
     */
    private function resolveContratados(Instituicao $instituicao): array
    {
        if ($this->subscriptionGuard->temPlanoPago($instituicao)) {
            $instituicao->loadMissing('planoAssinatura');
            $plano = $instituicao->planoAssinatura;

            if ($plano !== null) {
                return [
                    'modulos_contratados' => $this->normalizeModulos($plano->modulos),
                    'limite_alunos' => $plano->limite_alunos,
                    'em_trial' => false,
                ];
            }
        }

        $limiteGratuidade = $this->settings->maxAlunosSemPlanoPago();

        if ($this->subscriptionGuard->emGratuidade($instituicao)) {
            return [
                'modulos_contratados' => $this->catalogKeys(),
                'limite_alunos' => $limiteGratuidade,
                'em_trial' => $this->subscriptionGuard->emTrial($instituicao),
            ];
        }

        $instituicao->loadMissing('planoAssinatura');

        return [
            'modulos_contratados' => [],
            'limite_alunos' => $instituicao->planoAssinatura?->limite_alunos ?? $limiteGratuidade,
            'em_trial' => false,
        ];
    }

    /**
     * @return list<string>
     */
    public function modulos(Instituicao $instituicao): array
    {
        return $this->resolve($instituicao)['modulos'];
    }

    /**
     * @return list<string>
     */
    public function modulosContratados(Instituicao $instituicao): array
    {
        return $this->resolve($instituicao)['modulos_contratados'];
    }

    public function limiteAlunos(Instituicao $instituicao): ?int
    {
        return $this->resolve($instituicao)['limite_alunos'];
    }

    public function permiteModulo(Instituicao $instituicao, string $modulo): bool
    {
        return in_array($modulo, $this->modulos($instituicao), true);
    }

    public function moduloContratado(Instituicao $instituicao, string $modulo): bool
    {
        return in_array($modulo, $this->modulosContratados($instituicao), true);
    }

    /**
     * @param  mixed  $modulos
     * @return list<string>
     */
    public function normalizeModulos(mixed $modulos): array
    {
        if (! is_array($modulos)) {
            return [];
        }

        $allowed = $this->catalogKeys();

        return array_values(array_unique(array_filter(
            array_map('strval', $modulos),
            fn (string $key) => in_array($key, $allowed, true),
        )));
    }
}
