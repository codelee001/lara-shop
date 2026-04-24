<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AfterPaymentSuccess;
use App\Services\PromotionService;

final class HandlePromotionOnPayment
{
    public function __construct(
        private readonly PromotionService $promotionService,
    ) {}

    public function handle(AfterPaymentSuccess $event): void
    {
        $this->promotionService->handleOrderPromotion($event->order);
    }
}
