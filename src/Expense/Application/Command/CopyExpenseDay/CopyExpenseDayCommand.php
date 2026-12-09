<?php

declare(strict_types=1);

namespace App\Expense\Application\Command\CopyExpenseDay;

final readonly class CopyExpenseDayCommand
{
    /** @param string[] $targetDates dates Y-m-d */
    public function __construct(
        public string $personId,
        public string $sourceDate,
        public array $targetDates,
    ) {
    }
}
