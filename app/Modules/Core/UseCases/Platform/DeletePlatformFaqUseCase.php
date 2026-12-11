<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\FaqRepositoryInterface;
use App\Modules\Core\Models\Faq;

class DeletePlatformFaqUseCase
{
    public function __construct(
        private readonly FaqRepositoryInterface $faqs,
    ) {}

    public function execute(Faq $faq): void
    {
        $this->faqs->delete($faq);
    }
}
