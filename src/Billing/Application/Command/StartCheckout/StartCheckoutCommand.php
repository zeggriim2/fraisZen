<?php

declare(strict_types=1);

namespace App\Billing\Application\Command\StartCheckout;

final readonly class StartCheckoutCommand
{
    public function __construct(
        public string $userId,
        public string $plan,
        public string $successUrl,
        public string $cancelUrl,
    ) {
    }
}
