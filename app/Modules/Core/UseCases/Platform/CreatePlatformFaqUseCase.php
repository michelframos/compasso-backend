<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\FaqRepositoryInterface;
use App\Modules\Core\Models\Faq;

class CreatePlatformFaqUseCase
{
    public function __construct(
        private readonly FaqRepositoryInterface $faqs,
    ) {}

    public function execute(array $data): Faq
    {
        $data['ordem'] ??= 0;
        $data['ativo'] ??= true;

        return $this->faqs->create($data);
    }
}
