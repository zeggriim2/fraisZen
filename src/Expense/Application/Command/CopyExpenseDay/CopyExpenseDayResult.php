<?php

declare(strict_types=1);

namespace App\Expense\Application\Command\CopyExpenseDay;

final readonly class CopyExpenseDayResult
{
    /** @param list<array{date: string, type: string, reason: string}> $skipped */
    public function __construct(
        public string $seriesId,
        public int $created,
        public array $skipped,
    ) {
    }

    /** @return array{seriesId: string, created: int, skipped: list<array{date: string, type: string, reason: string}>} */
    public function toArray(): array
    {
        return [
            'seriesId' => $this->seriesId,
            'created' => $this->created,
            'skipped' => $this->skipped,
        ];
    }
}
