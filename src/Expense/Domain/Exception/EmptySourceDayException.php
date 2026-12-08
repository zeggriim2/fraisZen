<?php

declare(strict_types=1);

namespace App\Expense\Domain\Exception;

final class EmptySourceDayException extends \DomainException
{
    public static function onDate(string $date): self
    {
        return new self(sprintf('Aucun frais à copier le %s.', $date));
    }
}
