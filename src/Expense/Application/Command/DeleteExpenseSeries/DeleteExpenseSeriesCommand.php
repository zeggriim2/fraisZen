<?php

declare(strict_types=1);

namespace App\Expense\Application\Command\DeleteExpenseSeries;

final readonly class DeleteExpenseSeriesCommand
{
    public function __construct(public string $personId, public string $seriesId)
    {
    }
}
