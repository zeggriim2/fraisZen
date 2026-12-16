<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Stripe;

use App\Auth\Domain\Entity\User;
use App\Billing\Application\Checkout\CheckoutSessionCreatorInterface;
use Stripe\StripeClient;
use Webmozart\Assert\Assert;

/** @psalm-suppress UnusedClass Instantiated by Symfony's dependency injection container. */
final readonly class StripeCheckoutSessionCreator implements CheckoutSessionCreatorInterface
{
    public function __construct(
        private StripeClient $stripe,
        private string $priceIdMonthly,
        private string $priceIdYearly,
    ) {
    }

    public function create(User $user, string $plan, string $successUrl, string $cancelUrl): string
    {
        $priceId = 'yearly' === $plan ? $this->priceIdYearly : $this->priceIdMonthly;

        $params = [
            'mode' => 'subscription',
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'customer_email' => $user->email(),
            'metadata' => ['user_id' => $user->id()->value()],
            'subscription_data' => ['metadata' => ['user_id' => $user->id()->value()]],
        ];

        if ($user->stripeCustomerId()) {
            unset($params['customer_email']);
            $params['customer'] = $user->stripeCustomerId();
        }

        $url = $this->stripe->checkout->sessions->create($params)->url;
        Assert::string($url);

        return $url;
    }
}
