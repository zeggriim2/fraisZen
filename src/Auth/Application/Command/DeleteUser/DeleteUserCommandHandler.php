<?php

declare(strict_types=1);

namespace App\Auth\Application\Command\DeleteUser;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Application\Subscription\SubscriptionCancellerInterface;
use App\SharedKernel\Application\Bus\CommandHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Webmozart\Assert\Assert;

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
        $user = $this->repository->findById(UserId::fromString($command->userId));
        Assert::notNull($user);
        // D'abord Stripe : si la résiliation échoue, le compte reste, plutôt qu'un compte supprimé encore facturé.
        $customerId = $user->stripeCustomerId();
        if (null !== $customerId) {
            $this->subscriptionCanceller->cancelAllForCustomer($customerId);
        }

        $this->repository->delete($user);
    }
}
