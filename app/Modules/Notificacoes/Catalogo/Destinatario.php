<?php

namespace App\Modules\Notificacoes\Catalogo;

final readonly class Destinatario
{
    public function __construct(
        public string $nome,
        public string $numero,
    ) {}
}
