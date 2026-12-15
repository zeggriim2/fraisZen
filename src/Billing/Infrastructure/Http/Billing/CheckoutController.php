<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Http\Billing;

use App\Auth\Domain\Entity\User;
use App\Billing\Application\Command\StartCheckout\StartCheckoutCommand;
use App\SharedKernel\Application\Bus\CommandBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkout', name: 'checkout', methods: [Request::METHOD_POST])]
class CheckoutController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $data = json_decode($request->getContent(), true) ?? [];
        $origin = rtrim($request->headers->get('Origin', 'https://localhost:5173'), '/');

        $url = $this->commandBus->dispatch(new StartCheckoutCommand(
            userId: $user->id()->value(),
            plan: $data['plan'] ?? 'monthly',
            // Page d'attente du frontend : elle relit le compte jusqu'à ce que le webhook l'active.
            successUrl: $origin.'/checkout/success',
            cancelUrl: $origin.'/pricing?checkout=cancel',
        ));

        return $this->json(['url' => $url]);
    }
}
