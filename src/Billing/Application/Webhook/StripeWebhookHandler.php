<?php

declare(strict_types=1);

namespace App\Billing\Application\Webhook;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use Stripe\Checkout\Session;
use Stripe\Invoice;
use Stripe\Subscription;

final readonly class StripeWebhookHandler
{
    /**
     * Statut Stripe d'un abonnement → statut du compte. Les statuts absents (`incomplete`,
     * `paused`) sont transitoires ou inutilisés ici : le compte garde son statut.
     */
    private const STATUS_FROM_STRIPE = [
        Subscription::STATUS_ACTIVE => 'active',
        Subscription::STATUS_TRIALING => 'active',
        Subscription::STATUS_PAST_DUE => 'past_due',
        Subscription::STATUS_UNPAID => 'past_due',
        Subscription::STATUS_CANCELED => 'canceled',
        Subscription::STATUS_INCOMPLETE_EXPIRED => 'canceled',
    ];

    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function onCheckoutCompleted(Session $session): void
    {
        $userId = $session->metadata->user_id ?? null;
        if (!$userId) {
            return;
        }

        $user = $this->userRepository->findById(UserId::fromString($userId));
        if (!$user) {
            return;
        }

        if (is_string($session->customer)) {
            $user->setStripeCustomerId($session->customer);
        }
        $user->setSubscriptionStatus('active');
        $this->userRepository->save($user);
    }

    public function onPaymentFailed(Invoice $invoice): void
    {
        if (is_string($invoice->customer)) {
            $this->updateStatusByCustomer($invoice->customer, 'past_due');
        }
    }

    /**
     * Tout changement d'état de l'abonnement, dont le retour à `active` d'un compte `past_due`
     * après régularisation du paiement (Stripe n'envoie pas de nouveau `checkout.session.completed`).
     */
    public function onSubscriptionUpdated(Subscription $subscription): void
    {
        $status = self::STATUS_FROM_STRIPE[$subscription->status] ?? null;
        if (null !== $status && is_string($subscription->customer)) {
            $this->updateStatusByCustomer($subscription->customer, $status);
        }
    }

    public function onSubscriptionDeleted(Subscription $subscription): void
    {
        if (is_string($subscription->customer)) {
            $this->updateStatusByCustomer($subscription->customer, 'canceled');
        }
    }

    private function updateStatusByCustomer(string $customerId, string $status): void
    {
        $user = $this->userRepository->findByStripeCustomerId($customerId);
        if (!$user) {
            return;
        }

        $user->setSubscriptionStatus($status);
        $this->userRepository->save($user);
    }
}
