<?php

declare(strict_types=1);

use App\Auth\Application\Command\DeleteUser\DeleteUserCommand;
use App\Auth\Application\Command\DeleteUser\DeleteUserCommandHandler;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Application\Subscription\SubscriptionCancellerInterface;

const SELF_DELETE_USER_ID = '550e8400-e29b-41d4-a716-446655440011';

/**
 * @param list<string> $journal
 *
 * @return array{UserRepositoryInterface, SubscriptionCancellerInterface}
 */
function selfDeleteDoubles(User $user, array &$journal, bool $stripeFails = false): array
{
    $repository = new class($user, $journal) implements UserRepositoryInterface {
        /** @param list<string> $journal */
        public function __construct(private readonly User $user, private array &$journal) {}

        public function save(User $u): void {}
        public function delete(User $u): void { $this->journal[] = 'delete:'.$u->email(); }
        public function findById(UserId $id): ?User { return $this->user; }
        public function findByEmail(string $email): ?User { return null; }
        public function findByStripeCustomerId(string $id): ?User { return null; }
        public function findAll(): array { return []; }
        public function findByEmailLike(string $s): array { return []; }
        public function count(): int { return 0; }
    };

    $canceller = new class($journal, $stripeFails) implements SubscriptionCancellerInterface {
        /** @param list<string> $journal */
        public function __construct(private array &$journal, private readonly bool $fails) {}

        public function cancelAllForCustomer(string $stripeCustomerId): void
        {
            if ($this->fails) {
                throw new \RuntimeException('Stripe injoignable');
            }
            $this->journal[] = 'cancel:'.$stripeCustomerId;
        }
    };

    return [$repository, $canceller];
}

it('résilie l’abonnement Stripe avant de supprimer le compte', function () {
    $user = new User(UserId::fromString(SELF_DELETE_USER_ID), 'abonne@example.com', 'hash');
    $user->setStripeCustomerId('cus_abonne');
    $journal = [];
    [$repository, $canceller] = selfDeleteDoubles($user, $journal);

    (new DeleteUserCommandHandler($repository, $canceller))(new DeleteUserCommand(SELF_DELETE_USER_ID));

    expect($journal)->toBe(['cancel:cus_abonne', 'delete:abonne@example.com']);
});

it('supprime sans appeler Stripe un compte qui n’a jamais souscrit', function () {
    $user = new User(UserId::fromString(SELF_DELETE_USER_ID), 'gratuit@example.com', 'hash');
    $journal = [];
    [$repository, $canceller] = selfDeleteDoubles($user, $journal);

    (new DeleteUserCommandHandler($repository, $canceller))(new DeleteUserCommand(SELF_DELETE_USER_ID));

    expect($journal)->toBe(['delete:gratuit@example.com']);
});

it('garde le compte si la résiliation Stripe échoue', function () {
    $user = new User(UserId::fromString(SELF_DELETE_USER_ID), 'abonne@example.com', 'hash');
    $user->setStripeCustomerId('cus_abonne');
    $journal = [];
    [$repository, $canceller] = selfDeleteDoubles($user, $journal, stripeFails: true);

    expect(fn () => (new DeleteUserCommandHandler($repository, $canceller))(new DeleteUserCommand(SELF_DELETE_USER_ID)))
        ->toThrow(\RuntimeException::class);
    expect($journal)->toBe([]);
});
