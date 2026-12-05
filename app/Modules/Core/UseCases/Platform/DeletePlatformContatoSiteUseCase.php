<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\ContatoSiteRepositoryInterface;
use App\Modules\Core\Models\ContatoSite;

class DeletePlatformContatoSiteUseCase
{
    public function __construct(
        private readonly ContatoSiteRepositoryInterface $contatos,
    ) {}

    public function execute(ContatoSite $contato): void
    {
        $this->contatos->delete($contato);
    }
}
