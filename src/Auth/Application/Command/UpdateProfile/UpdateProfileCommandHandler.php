<?php

declare(strict_types=1);

namespace App\Auth\Application\Command\UpdateProfile;

use App\Auth\Domain\Exception\UserAlreadyExistsException;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Auth\Domain\ValueObject\UserId;
use App\SharedKernel\Application\Bus\CommandHandlerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Webmozart\Assert\Assert;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class UpdateProfileCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private JWTTokenManagerInterface $jwtManager,
    ) {
    }

    /**
     * Le jeton JWT désigne le compte par son email : en changer invalide le jeton en cours.
     *
     * @return string|null le nouveau jeton si l'email a changé, null sinon
     */
    public function __invoke(UpdateProfileCommand $command): ?string
    {
        $user = $this->repository->findById(UserId::fromString($command->userId));
        Assert::notNull($user);

        $emailChanged = $user->email() !== $command->email;
        if ($emailChanged) {
            $existing = $this->repository->findByEmail($command->email);
            if (null !== $existing) {
                throw UserAlreadyExistsException::withEmail($command->email);
            }
            $user->setEmail($command->email);
        }

        $user->setDefaultYear($command->defaultYear);
        $user->setDefaultFiscalPower($command->defaultFiscalPower);

        $this->repository->save($user);

        return $emailChanged ? $this->jwtManager->create($user) : null;
    }
}
