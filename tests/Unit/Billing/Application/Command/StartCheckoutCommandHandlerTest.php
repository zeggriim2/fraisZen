<?php

declare(strict_types=1);

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Application\Checkout\CheckoutSessionCreatorInterface;
use App\Billing\Application\Command\StartCheckout\StartCheckoutCommand;
use App\Billing\Application\Command\StartCheckout\StartCheckoutCommandHandler;
use App\Billing\Domain\Exception\SubscriptionAlreadyOngoingException;

const CHECKOUT_USER_ID = '550e8400-e29b-41d4-a716-446655440031';

/** @param list<string> $journal Sessions de paiement créées. */
function checkoutHandler(?string $status, array &$journal): StartCheckoutCommandHandler
{
    $user = new User(UserId::fromString(CHECKOUT_USER_ID), 'client@example.com', 'hash');
    if (null !== $status) {
        $user->setSubscriptionStatus($status);
    }

    $repository = new class($user) implements UserRepositoryInterface {
        public function __construct(private readonly User $user) {}

        public function save(User $u): void {}
        public function delete(User $u): void {}
        public function findById(UserId $id): ?User { return $id->value() === $this->user->id()->value() ? $this->user : null; }
        public function findByEmail(string $email): ?User { return null; }
        public function findByStripeCustomerId(string $id): ?User { return null; }
        public function findAll(): array { return []; }
        public function findByEmailLike(string $s): array { return []; }
        public function count(): int { return 0; }
    };

    $sessions = new class($journal) implements CheckoutSessionCreatorInterface {
        /** @param list<string> $journal */
        public function __construct(private array &$journal) {}

        public function create(User $user, string $plan, string $successUrl, string $cancelUrl): string
        {
            $this->journal[] = implode(' ', [$user->email(), $plan, $successUrl, $cancelUrl]);

            return 'https://checkout.stripe.test/session';
        }
    };

    return new StartCheckoutCommandHandler($repository, $sessions);
}

function startCheckout(): StartCheckoutCommand
{
    return new StartCheckoutCommand(CHECKOUT_USER_ID, 'yearly', 'https://app.test/ok', 'https://app.test/annule');
}

it('ouvre une session de paiement pour un compte sans abonnement en cours', function (?string $status) {
    $journal = [];

    $url = checkoutHandler($status, $journal)(startCheckout());

    expect($url)->toBe('https://checkout.stripe.test/session')
        ->and($journal)->toBe(['client@example.com yearly https://app.test/ok https://app.test/annule']);
})->with(['jamais abonné' => [null], 'résilié' => ['canceled'], 'désactivé' => ['inactive']]);

it('refuse un second abonnement à un compte déjà actif', function () {
    $journal = [];
    $handler = checkoutHandler('active', $journal);

    expect(fn () => $handler(startCheckout()))
        ->toThrow(SubscriptionAlreadyOngoingException::class, 'Votre abonnement est déjà actif');
    expect($journal)->toBe([]);
});

it('renvoie un compte en échec de paiement vers le portail', function () {
    $journal = [];
    $handler = checkoutHandler('past_due', $journal);

    expect(fn () => $handler(startCheckout()))
        ->toThrow(SubscriptionAlreadyOngoingException::class, 'Gérer mon abonnement');
    expect($journal)->toBe([]);
});
