<?php

declare(strict_types=1);

use App\Admin\Application\Query\GetUserList\GetUserListQuery;
use App\Admin\Application\Query\GetUserList\GetUserListQueryHandler;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Person\Domain\Entity\Person;
use App\Person\Domain\Repository\PersonRepositoryInterface;
use App\Person\Domain\ValueObject\PersonId;

function userListHandler(User ...$users): GetUserListQueryHandler
{
    $userRepository = new class($users) implements UserRepositoryInterface {
        /** @param list<User> $users */
        public function __construct(private readonly array $users) {}
        public function findByEmail(string $email): ?User { return null; }
        public function save(User $u): void {}
        public function delete(User $u): void {}
        public function findById(UserId $id): ?User { return null; }
        public function findByStripeCustomerId(string $id): ?User { return null; }
        public function findAll(): array { return $this->users; }
        public function findByEmailLike(string $s): array { return $this->users; }
        public function count(): int { return count($this->users); }
    };

    $personRepository = new class implements PersonRepositoryInterface {
        public function save(Person $person): void {}
        public function delete(Person $person): void {}
        public function findById(PersonId $id): ?Person { return null; }
        public function findAllByUserId(string $userId): array { return []; }
    };

    return new GetUserListQueryHandler($userRepository, $personRepository);
}

function userWithStatus(string $id, string $email, ?string $status): User
{
    $user = new User(UserId::fromString($id), $email, 'hashed_password');
    if (null !== $status) {
        $user->setSubscriptionStatus($status);
    }

    return $user;
}

function listedEmails(GetUserListQueryHandler $handler, string $status): array
{
    $result = $handler(new GetUserListQuery(search: '', status: $status, page: 1));

    return array_column($result['items'], 'email');
}

beforeEach(function () {
    $this->handler = userListHandler(
        userWithStatus('550e8400-e29b-41d4-a716-446655440001', 'actif@example.com', 'active'),
        userWithStatus('550e8400-e29b-41d4-a716-446655440002', 'inactif@example.com', 'inactive'),
        userWithStatus('550e8400-e29b-41d4-a716-446655440003', 'aucun@example.com', null),
    );
});

it("filtre « none » : seulement les comptes sans abonnement", function () {
    expect(listedEmails($this->handler, 'none'))->toBe(['aucun@example.com']);
});

it("filtre « inactive » : n'inclut pas les comptes sans abonnement", function () {
    expect(listedEmails($this->handler, 'inactive'))->toBe(['inactif@example.com']);
});

it('sans filtre : tous les comptes', function () {
    expect(listedEmails($this->handler, ''))->toHaveCount(3);
});
