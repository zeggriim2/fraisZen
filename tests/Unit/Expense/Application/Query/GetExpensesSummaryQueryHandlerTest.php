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

const SUMMARY_PERSON_ID = 'b0753f95-5ad1-4529-9ac8-35a89ceaa524';

function summaryTrip(string $date, float $km, ?int $power, VehicleType $type = VehicleType::Car): TravelExpense
{
    return new TravelExpense(ExpenseId::generate(), SUMMARY_PERSON_ID, new DateTimeImmutable($date), null, null, null, $km, $power, false, $type);
}

/**
 * @param list<TravelExpense> $expenses
 *
 * @return array<string, mixed>
 */
function runSummary(
    ExpenseRepositoryInterface&PHPUnit\Framework\MockObject\Stub $repository,
    FiscalConfigRepositoryInterface&PHPUnit\Framework\MockObject\Stub $fiscalConfig,
    array $expenses,
    int $year = 2025,
): array {
    $repository->method('findByPersonAndYear')->willReturn($expenses);
    $fiscalConfig->method('findByYear')->willReturn(null);
    // Aucun barème en base : le calculateur prend le barème officiel codé en PHP.
    $baremes = new class implements BaremeKilometriqueRepositoryInterface {
        public function findByYear(int $year): ?BaremeKilometrique { return null; }
        public function findAll(): array { return []; }
        public function save(BaremeKilometrique $bareme): void {}
    };

    $handler = new GetExpensesSummaryQueryHandler($repository, new KilometricAllowanceCalculator($baremes), $fiscalConfig);

    return $handler(new GetExpensesSummaryQuery(SUMMARY_PERSON_ID, $year));
}

it('répartit la déduction du véhicule entre ses trajets au prorata des kilomètres', function (): void {
    $summary = runSummary($this->createStub(ExpenseRepositoryInterface::class), $this->createStub(FiscalConfigRepositoryInterface::class), [
        summaryTrip('2025-03-01', 7000.0, 5),
        summaryTrip('2025-01-15', 3000.0, 5),
    ]);

    // 10 000 km en 5 CV → tranche 2 : 10 000 × 0,357 + 1 395 = 4 965 €, soit 30 % et 70 %.
    expect($summary['travel']['deduction'])->toBe(4965.0)
        ->and($summary['travel']['breakdown'])->toHaveCount(1)
        ->and($summary['travel']['breakdown'][0]['deduction'])->toBe(4965.0)
        ->and(array_column($summary['travel']['trips'], 'deduction'))->toBe([1489.5, 3475.5]);
});

it('isole chaque véhicule et rattache un trajet sans puissance à son propre groupe', function (): void {
    $summary = runSummary($this->createStub(ExpenseRepositoryInterface::class), $this->createStub(FiscalConfigRepositoryInterface::class), [
        summaryTrip('2025-01-10', 1200.0, 5),
        summaryTrip('2025-01-11', 800.0, null),
        summaryTrip('2025-01-12', 500.0, 4, VehicleType::Motorcycle),
    ]);

    $breakdown = $summary['travel']['breakdown'];
    expect($breakdown)->toHaveCount(3);

    foreach ($summary['travel']['trips'] as $trip) {
        expect($trip['deduction'])->toBeGreaterThan(0.0);
    }
    // Un seul trajet par véhicule : chaque trajet porte la déduction entière de son groupe.
    expect(array_column($summary['travel']['trips'], 'deduction'))->toEqualCanonicalizing(array_column($breakdown, 'deduction'))
        ->and($summary['travel']['deduction'])->toBe(round(array_sum(array_column($breakdown, 'deduction')), 2))
        ->and($summary['total'])->toBe($summary['travel']['deduction']);
});

it('garde la somme des parts de trajets à moins d’un centime près par trajet', function (): void {
    $summary = runSummary($this->createStub(ExpenseRepositoryInterface::class), $this->createStub(FiscalConfigRepositoryInterface::class), [
        summaryTrip('2025-02-01', 1000.0, 5),
        summaryTrip('2025-02-02', 1000.0, 5),
        summaryTrip('2025-02-03', 1000.0, 5),
    ]);

    $sum = array_sum(array_column($summary['travel']['trips'], 'deduction'));

    expect(abs($sum - $summary['travel']['deduction']))->toBeLessThanOrEqual(0.03);
});

it('renvoie le détail vide et l’abattement forfaitaire de l’année sans trajet', function (): void {
    $summary = runSummary($this->createStub(ExpenseRepositoryInterface::class), $this->createStub(FiscalConfigRepositoryInterface::class), [], 2024);

    expect($summary['travel']['trips'])->toBe([])
        ->and($summary['travel']['breakdown'])->toBe([])
        ->and($summary['travel']['deduction'])->toBe(0.0)
        ->and($summary['standardDeduction'])->toMatchArray(['minimum' => 504, 'maximum' => 14426, 'referenceYear' => 2024]);
});
