<?php

declare(strict_types=1);

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\ValueObject\UserId;
use App\Billing\Infrastructure\Http\Billing\CheckoutController;
use App\SharedKernel\Application\Bus\CommandBusInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

// `/checkout/success` est la page d'attente du frontend (`router/index.ts`), seule à ne pas
// renvoyer vers les offres tant que le webhook n'a pas activé le compte.
it('fait revenir le client sur la page d’attente après le paiement', function () {
    $bus = new class implements CommandBusInterface {
        public ?object $command = null;

        public function dispatch(object $command): mixed
        {
            $this->command = $command;

            return 'https://checkout.stripe.test/session';
        }
    };
    $user = new User(UserId::fromString('550e8400-e29b-41d4-a716-446655440032'), 'client@example.com', 'hash');
    $tokens = new TokenStorage();
    $tokens->setToken(new UsernamePasswordToken($user, 'api', $user->getRoles()));
    $container = new Container();
    $container->set('security.token_storage', $tokens);
    $controller = new CheckoutController($bus);
    $controller->setContainer($container);

    $response = $controller(Request::create(
        '/api/billing/checkout',
        'POST',
        server: ['HTTP_ORIGIN' => 'https://fraiszen.test'],
        content: '{"plan":"yearly"}',
    ));

    expect($response->getContent())->toBe('{"url":"https:\/\/checkout.stripe.test\/session"}')
        ->and($bus->command->userId)->toBe('550e8400-e29b-41d4-a716-446655440032')
        ->and($bus->command->plan)->toBe('yearly')
        ->and($bus->command->successUrl)->toBe('https://fraiszen.test/checkout/success')
        ->and($bus->command->cancelUrl)->toBe('https://fraiszen.test/pricing?checkout=cancel');
});
