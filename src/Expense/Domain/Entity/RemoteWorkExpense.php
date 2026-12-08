<?php

declare(strict_types=1);

namespace App\Expense\Domain\Entity;

use App\Expense\Domain\Enum\ExpenseType;
use App\Expense\Domain\ValueObject\ExpenseCopyRates;
use App\Expense\Domain\ValueObject\ExpenseId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class RemoteWorkExpense extends Expense
{
    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private string $dailyAllowance;

    public function __construct(ExpenseId $id, string $personId, \DateTimeImmutable $date, ?string $description, float $dailyAllowance = 2.70)
    {
        parent::__construct($id, $personId, $date, $description);
        $this->dailyAllowance = (string) $dailyAllowance;
    }

    public function type(): ExpenseType
    {
        return ExpenseType::RemoteWork;
    }

    public function amount(): float
    {
        return (float) $this->dailyAllowance;
    }

    public function copyTo(ExpenseId $id, \DateTimeImmutable $date, string $seriesId, ExpenseCopyRates $rates): static
    {
        $copy = new static($id, $this->personId, $date, $this->description, $rates->remoteWorkDailyAllowance);
        $copy->seriesId = $seriesId;

        return $copy;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->baseArray();
    }
}
