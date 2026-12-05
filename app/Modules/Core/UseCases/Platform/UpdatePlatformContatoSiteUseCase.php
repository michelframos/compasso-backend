<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\ContatoSiteRepositoryInterface;
use App\Modules\Core\Models\ContatoSite;

class UpdatePlatformContatoSiteUseCase
{
    public function __construct(
        private readonly ContatoSiteRepositoryInterface $contatos,
    ) {}

    /**
     * Só status e observação interna são editáveis; a mensagem do visitante é imutável.
     */
    public function execute(ContatoSite $contato, array $data): ContatoSite
    {
        return $this->contatos->update($contato, array_intersect_key($data, array_flip([
            'status',
            'observacao_interna',
        ])));
    }
}
