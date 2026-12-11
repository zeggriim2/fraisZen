<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Stripe;

use App\Billing\Application\Subscription\SubscriptionCancellerInterface;
use Stripe\StripeClient;
use Stripe\Subscription;

/** @psalm-suppress UnusedClass Instantiated by Symfony's dependency injection container. */
final readonly class StripeSubscriptionCanceller implements SubscriptionCancellerInterface
{
    /** Statuts terminaux : rien à résilier. */
    private const FINISHED = [Subscription::STATUS_CANCELED, Subscription::STATUS_INCOMPLETE_EXPIRED];

    public function __construct(private StripeClient $stripe)
    {
    }

    public function cancelAllForCustomer(string $stripeCustomerId): void
    {
        // Sans filtre de statut, Stripe liste les abonnements non résiliés.
        $subscriptions = $this->stripe->subscriptions->all(['customer' => $stripeCustomerId, 'limit' => 100]);

        foreach ($subscriptions->autoPagingIterator() as $subscription) {
            if (in_array($subscription->status, self::FINISHED, true)) {
                continue;
            }
            $this->stripe->subscriptions->cancel($subscription->id, ['invoice_now' => false, 'prorate' => false]);
        }
    }
}
