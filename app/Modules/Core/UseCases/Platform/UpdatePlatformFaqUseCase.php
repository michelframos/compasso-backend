<?php

namespace App\Modules\Core\UseCases\Platform;

use App\Modules\Core\Contracts\FaqRepositoryInterface;
use App\Modules\Core\Models\Faq;

class UpdatePlatformFaqUseCase
{
    public function __construct(
        private readonly FaqRepositoryInterface $faqs,
    ) {}

    public function execute(Faq $faq, array $data): Faq
    {
        return $this->faqs->update($faq, $data);
    }
}
