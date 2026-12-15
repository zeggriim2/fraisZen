<?php

declare(strict_types=1);

use App\Auth\Application\Command\UpdateProfile\UpdateProfileCommand;
use App\Auth\Application\Command\UpdateProfile\UpdateProfileCommandHandler;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Exception\UserAlreadyExistsException;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

const PROFILE_USER_ID = '550e8400-e29b-41d4-a716-446655440010';

beforeEach(function () {
    $this->user = new User(UserId::fromString(PROFILE_USER_ID), 'ancien@example.com', 'hash');
    $this->other = new User(UserId::fromString('550e8400-e29b-41d4-a716-446655440011'), 'pris@example.com', 'hash');

    $repo = $this->createStub(UserRepositoryInterface::class);
    $repo->method('findById')->willReturn($this->user);
    $repo->method('findByEmail')->willReturnCallback(
        fn (string $email): ?User => 'pris@example.com' === $email ? $this->other : null,
    );

    // Comme le vrai jeton, celui-ci désigne le compte par son identifiant au moment de sa création.
    $jwt = $this->createStub(JWTTokenManagerInterface::class);
    $jwt->method('create')->willReturnCallback(
        static fn (UserInterface $user): string => 'jeton:'.$user->getUserIdentifier(),
    );

    $this->handler = new UpdateProfileCommandHandler($repo, $jwt);
});

it('délivre un jeton au nouvel email quand l\'email change', function () {
    $token = ($this->handler)(new UpdateProfileCommand(PROFILE_USER_ID, 'nouveau@example.com', 2025, 5));

    expect($token)->toBe('jeton:nouveau@example.com');
});

it('ne délivre aucun jeton quand l\'email ne change pas', function () {
    $token = ($this->handler)(new UpdateProfileCommand(PROFILE_USER_ID, 'ancien@example.com', 2024, 7));

    expect($token)->toBeNull();
    expect($this->user->defaultYear())->toBe(2024);
    expect($this->user->defaultFiscalPower())->toBe(7);
});

it('refuse un email déjà pris et garde l\'ancien', function () {
    expect(fn () => ($this->handler)(new UpdateProfileCommand(PROFILE_USER_ID, 'pris@example.com', null, null)))
        ->toThrow(UserAlreadyExistsException::class);

    expect($this->user->email())->toBe('ancien@example.com');
});
