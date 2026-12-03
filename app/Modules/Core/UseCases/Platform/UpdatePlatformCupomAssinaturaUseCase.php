<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\CupomAssinaturaRepositoryInterface;
use App\Modules\Core\Models\CupomAssinatura;
use Illuminate\Validation\ValidationException;

class UpdatePlatformCupomAssinaturaUseCase
{
    public function __construct(
        private readonly CupomAssinaturaRepositoryInterface $cupons,
    ) {}

    public function execute(CupomAssinatura $cupom, array $data): CupomAssinatura
    {
        $usos = (int) ($cupom->usos_count ?? $cupom->usos()->count());

        if (isset($data['max_usos']) && (int) $data['max_usos'] < $usos) {
            throw ValidationException::withMessages([
                'max_usos' => ["O cupom já foi utilizado {$usos} vez(es); o máximo não pode ser menor que isso."],
            ]);
        }

        $data['ativo'] = $data['ativo'] ?? $cupom->ativo;

        return $this->cupons->update($cupom, $data);
    }
}
