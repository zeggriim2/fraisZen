<?php

declare(strict_types=1);

namespace App\Billing\Application\Command\StartCheckout;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Application\Checkout\CheckoutSessionCreatorInterface;
use App\Billing\Domain\Exception\SubscriptionAlreadyOngoingException;
use App\SharedKernel\Application\Bus\CommandHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Webmozart\Assert\Assert;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class StartCheckoutCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private CheckoutSessionCreatorInterface $checkoutSessionCreator,
    ) {
    }

    public function __invoke(StartCheckoutCommand $command): string
    {
        $user = $this->userRepository->findById(UserId::fromString($command->userId));
        Assert::notNull($user);

        // Un abonnement en cours ne se souscrit pas deux fois ; en échec de paiement, il se régularise dans le portail.
        match ($user->subscriptionStatus()) {
            'active' => throw SubscriptionAlreadyOngoingException::active(),
            'past_due' => throw SubscriptionAlreadyOngoingException::pastDue(),
            default => null,
        };

        return $this->checkoutSessionCreator->create($user, $command->plan, $command->successUrl, $command->cancelUrl);
    }
}
