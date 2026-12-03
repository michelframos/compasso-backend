<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\CupomAssinaturaRepositoryInterface;
use App\Modules\Core\Models\CupomAssinatura;

/**
 * Exclusão lógica: assinaturas já criadas com o cupom mantêm o histórico do desconto.
 */
class DeletePlatformCupomAssinaturaUseCase
{
    public function __construct(
        private readonly CupomAssinaturaRepositoryInterface $cupons,
    ) {}

    public function execute(CupomAssinatura $cupom): void
    {
        $this->cupons->delete($cupom);
    }
}
