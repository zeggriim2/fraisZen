<?php

declare(strict_types=1);

namespace App\Expense\Domain\ValueObject;

/**
 * Taux fiscaux de l'année cible appliqués lors de la copie d'un frais.
 */
final readonly class ExpenseCopyRates
{
    public function __construct(
        public float $remoteWorkDailyAllowance,
        public float $homeMealValue,
    ) {
    }
}
