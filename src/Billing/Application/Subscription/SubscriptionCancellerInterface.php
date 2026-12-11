<?php

declare(strict_types=1);

namespace App\Billing\Application\Subscription;

interface SubscriptionCancellerInterface
{
    /**
     * Résilie tout de suite les abonnements en cours du client Stripe, sans remboursement
     * ni facture de prorata. Lève une exception si le prestataire ne répond pas :
     * l'appelant ne doit alors pas poursuivre (un compte supprimé resterait facturé).
     */
    public function cancelAllForCustomer(string $stripeCustomerId): void;
}
