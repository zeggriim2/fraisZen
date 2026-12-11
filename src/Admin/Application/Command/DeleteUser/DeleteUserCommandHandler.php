<?php

declare(strict_types=1);

namespace App\Admin\Application\Command\DeleteUser;

use App\Auth\Domain\Exception\UserNotFoundException;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Application\Subscription\SubscriptionCancellerInterface;
use App\SharedKernel\Application\Bus\CommandHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class DeleteUserCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private SubscriptionCancellerInterface $subscriptionCanceller,
    ) {
    }

    public function __invoke(DeleteUserCommand $command): void
    {
        $user = $this->repository->findById(UserId::fromString($command->userId))
            ?? throw UserNotFoundException::withId($command->userId);

        // D'abord Stripe : si la résiliation échoue, le compte reste, plutôt qu'un compte supprimé encore facturé.
        $customerId = $user->stripeCustomerId();
        if (null !== $customerId) {
            $this->subscriptionCanceller->cancelAllForCustomer($customerId);
        }

        $this->repository->delete($user);
    }
}
