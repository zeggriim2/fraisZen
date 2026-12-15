<?php

declare(strict_types=1);

namespace App\Billing\Application\Checkout;

use App\Auth\Domain\Entity\User;

interface CheckoutSessionCreatorInterface
{
    /** Ouvre une session de paiement d'abonnement et renvoie l'URL où envoyer le client. */
    public function create(User $user, string $plan, string $successUrl, string $cancelUrl): string;
}
