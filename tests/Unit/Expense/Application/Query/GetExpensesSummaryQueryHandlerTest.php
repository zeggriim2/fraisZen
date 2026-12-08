<?php

declare(strict_types=1);

use App\Admin\Domain\Entity\FiscalConfig;
use App\Admin\Domain\Repository\FiscalConfigRepositoryInterface;
use App\Expense\Application\Query\GetExpensesSummary\GetExpensesSummaryQuery;
use App\Expense\Application\Query\GetExpensesSummary\GetExpensesSummaryQueryHandler;
use App\Expense\Domain\Entity\BaremeKilometrique;
use App\Expense\Domain\Entity\Expense;
use App\Expense\Domain\Entity\MealExpense;
use App\Expense\Domain\Entity\ParkingExpense;
use App\Expense\Domain\Entity\RemoteWorkExpense;
use App\Expense\Domain\Entity\TollExpense;
use App\Expense\Domain\Entity\TravelExpense;
use App\Expense\Domain\Enum\VehicleType;
use App\Expense\Domain\Repository\BaremeKilometriqueRepositoryInterface;
use App\Expense\Domain\Repository\ExpenseRepositoryInterface;
use App\Expense\Domain\Service\KilometricAllowanceCalculator;
use App\Expense\Domain\ValueObject\ExpenseCopyRates;
use App\Expense\Domain\ValueObject\ExpenseId;

function summaryTestSummaryFor(ExpenseRepositoryInterface $repository): array
{
    $fiscalRepository = new class implements FiscalConfigRepositoryInterface {
        public function findByYear(int $year): ?FiscalConfig
        {
            return new FiscalConfig(2026, '2.90', '5.60');
        }

        public function findAll(): array
        {
            return [];
        }

        public function save(FiscalConfig $config): void
        {
        }
    };

    $baremeRepository = new class implements BaremeKilometriqueRepositoryInterface {
        public function findByYear(int $year): ?BaremeKilometrique
        {
            return null;
        }

        public function findAll(): array
        {
            return [];
        }

        public function save(BaremeKilometrique $bareme): void
        {
        }
    };

    $handler = new GetExpensesSummaryQueryHandler($repository, new KilometricAllowanceCalculator($baremeRepository), $fiscalRepository);

    return $handler(new GetExpensesSummaryQuery('person-1', 2026));
}

/** @return Expense[] */
function summaryTestDayOfExpenses(DateTimeImmutable $date): array
{
    return [
        new TravelExpense(ExpenseId::generate(), 'person-1', $date, 'bureau', 'Paris', 'La Défense', 18.0, 5, true, VehicleType::Car, false),
        new RemoteWorkExpense(ExpenseId::generate(), 'person-1', $date, null, 2.90),
        new TollExpense(ExpenseId::generate(), 'person-1', $date, null, 7.40, 'A6', 'A7'),
        new MealExpense(ExpenseId::generate(), 'person-1', $date, null, 14.00, 5.60, 4.50, false),
        new ParkingExpense(ExpenseId::generate(), 'person-1', $date, null, 12.00, 'Gare'),
    ];
}

it('donne le même récapitulatif pour des copies que pour une saisie à la main', function () {
    $days = [new DateTimeImmutable('2026-01-12'), new DateTimeImmutable('2026-01-13'), new DateTimeImmutable('2026-01-14')];

    $manual = [];
    foreach ($days as $day) {
        array_push($manual, ...summaryTestDayOfExpenses($day));
    }

    $firstDay = summaryTestDayOfExpenses($days[0]);
    $rates = new ExpenseCopyRates(2.90, 5.60);
    $copied = $firstDay;
    foreach ([$days[1], $days[2]] as $target) {
        foreach ($firstDay as $source) {
            $copied[] = $source->copyTo(ExpenseId::generate(), $target, '0b0d6c1e-9a7f-4a8e-9a54-2f8f3c1d7e10', $rates);
        }
    }

    $repositoryFor = function (array $expenses): ExpenseRepositoryInterface {
        $repository = $this->createMock(ExpenseRepositoryInterface::class);
        $repository->method('findByPersonAndYear')->willReturn($expenses);

        return $repository;
    };

    expect(summaryTestSummaryFor($repositoryFor($copied)))->toEqual(summaryTestSummaryFor($repositoryFor($manual)));
});
