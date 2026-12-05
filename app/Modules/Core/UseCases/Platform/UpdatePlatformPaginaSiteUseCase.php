<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\PaginaSiteRepositoryInterface;
use App\Modules\Core\Models\PaginaSite;
use App\Modules\Core\Support\HtmlSanitizer;

class UpdatePlatformPaginaSiteUseCase
{
    public function __construct(
        private readonly PaginaSiteRepositoryInterface $paginas,
        private readonly HtmlSanitizer $sanitizer,
    ) {}

    public function execute(PaginaSite $pagina, array $data): PaginaSite
    {
        // O slug é fixo; o HTML é sanitizado antes de persistir (e novamente nunca confiado no site).
        unset($data['slug']);

        if (array_key_exists('conteudo', $data)) {
            $limpo = $this->sanitizer->sanitize($data['conteudo']);
            $data['conteudo'] = trim(strip_tags($limpo)) === '' ? null : $limpo;
        }

        return $this->paginas->update($pagina, $data);
    }
}
