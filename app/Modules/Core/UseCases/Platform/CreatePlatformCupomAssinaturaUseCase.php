<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\CupomAssinaturaRepositoryInterface;
use App\Modules\Core\Models\CupomAssinatura;

class CreatePlatformCupomAssinaturaUseCase
{
    public function __construct(
        private readonly CupomAssinaturaRepositoryInterface $cupons,
    ) {}

    public function execute(array $data): CupomAssinatura
    {
        $data['ativo'] = $data['ativo'] ?? true;

        return $this->cupons->create($data);
    }
}
