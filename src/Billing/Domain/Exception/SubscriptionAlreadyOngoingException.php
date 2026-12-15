<?php

declare(strict_types=1);

namespace App\Billing\Domain\Exception;

use App\SharedKernel\Domain\Exception\ConflictException;

/** Les messages sont affichés tels quels sur la page des offres. */
final class SubscriptionAlreadyOngoingException extends ConflictException
{
    public static function active(): self
    {
        return new self('Votre abonnement est déjà actif : inutile de vous abonner de nouveau.');
    }

    public static function pastDue(): self
    {
        return new self('Votre abonnement est toujours en cours, mais le dernier paiement a échoué. Mettez à jour votre carte depuis « Gérer mon abonnement », sans vous abonner de nouveau.');
    }
}
