<?php

declare(strict_types=1);

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Application\Webhook\StripeWebhookHandler;
use Stripe\Subscription;

function webhookUser(string $status): User
{
    $user = new User(UserId::fromString('550e8400-e29b-41d4-a716-446655440021'), 'abonne@example.com', 'hash');
    $user->setStripeCustomerId('cus_abonne');
    $user->setSubscriptionStatus($status);

    return $user;
}

function webhookRepository(User $user): UserRepositoryInterface
{
    return new class($user) implements UserRepositoryInterface {
        public function __construct(private readonly User $user) {}

        public function save(User $u): void {}
        public function delete(User $u): void {}
        public function findById(UserId $id): ?User { return null; }
        public function findByEmail(string $email): ?User { return null; }
        public function findByStripeCustomerId(string $id): ?User { return $id === $this->user->stripeCustomerId() ? $this->user : null; }
        public function findAll(): array { return []; }
        public function findByEmailLike(string $s): array { return []; }
        public function count(): int { return 0; }
    };
}

function subscriptionEvent(string $status, string $customer = 'cus_abonne'): Subscription
{
    return Subscription::constructFrom(['id' => 'sub_1', 'object' => 'subscription', 'customer' => $customer, 'status' => $status]);
}

it('remet actif un abonné en échec de paiement une fois le paiement régularisé', function () {
    $user = webhookUser('past_due');

    (new StripeWebhookHandler(webhookRepository($user)))->onSubscriptionUpdated(subscriptionEvent('active'));

    expect($user->subscriptionStatus())->toBe('active');
});

it('reporte le statut Stripe sur le compte', function (string $stripeStatus, string $expected) {
    $user = webhookUser('active');

    (new StripeWebhookHandler(webhookRepository($user)))->onSubscriptionUpdated(subscriptionEvent($stripeStatus));

    expect($user->subscriptionStatus())->toBe($expected);
})->with([
    'essai' => ['trialing', 'active'],
    'impayé' => ['past_due', 'past_due'],
    'impayé définitif' => ['unpaid', 'past_due'],
    'résilié' => ['canceled', 'canceled'],
    'jamais payé, expiré' => ['incomplete_expired', 'canceled'],
]);

it('ne touche pas au compte pour un statut transitoire', function (string $stripeStatus) {
    $user = webhookUser('past_due');

    (new StripeWebhookHandler(webhookRepository($user)))->onSubscriptionUpdated(subscriptionEvent($stripeStatus));

    expect($user->subscriptionStatus())->toBe('past_due');
})->with(['incomplete', 'paused']);

it('ignore un client Stripe inconnu', function () {
    $user = webhookUser('past_due');

    (new StripeWebhookHandler(webhookRepository($user)))->onSubscriptionUpdated(subscriptionEvent('active', 'cus_inconnu'));

    expect($user->subscriptionStatus())->toBe('past_due');
});
