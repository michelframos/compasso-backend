<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Services\CupomAssinaturaService;
use App\Modules\Core\Support\InstituicaoContext;
use Illuminate\Validation\ValidationException;

/**
 * Pré-visualização do desconto de um cupom para a escola atual (sem registrar uso).
 */
class ValidarCupomAssinaturaUseCase
{
    public function __construct(
        private readonly CupomAssinaturaService $cupons,
    ) {}

    /**
     * @return array{codigo: string, tipo: string, valor: float, preco_original: float, desconto: float, preco_final: float, duracao_meses: int|null}
     */
    public function execute(string $codigo, int $idPlano, string $cycle = AssinaturaCobranca::CYCLE_MONTHLY): array
    {
        $instituicaoId = InstituicaoContext::id();

        if ($instituicaoId === null) {
            throw ValidationException::withMessages([
                'tenant' => ['Informe a instituição no header X-Tenant-Slug.'],
            ]);
        }

        $plano = PlanoAssinatura::query()->whereKey($idPlano)->where('ativo', true)->first();

        if ($plano === null) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Plano inválido ou indisponível.'],
            ]);
        }

        $r = $this->cupons->validar($codigo, $plano, $instituicaoId, cycle: $cycle);

        return [
            'codigo' => $r['cupom']->codigo,
            'tipo' => $r['cupom']->tipo,
            'valor' => (float) $r['cupom']->valor,
            'preco_original' => $r['preco_original'],
            'desconto' => $r['desconto'],
            'preco_final' => $r['preco_final'],
            'duracao_meses' => $r['duracao_meses'],
        ];
    }
}
