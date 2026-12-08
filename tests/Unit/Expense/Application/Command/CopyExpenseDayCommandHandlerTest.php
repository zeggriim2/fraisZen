<?php

declare(strict_types=1);

use App\Admin\Domain\Entity\FiscalConfig;
use App\Admin\Domain\Repository\FiscalConfigRepositoryInterface;
use App\Expense\Application\Command\CopyExpenseDay\CopyExpenseDayCommand;
use App\Expense\Application\Command\CopyExpenseDay\CopyExpenseDayCommandHandler;
use App\Expense\Application\Command\CopyExpenseDay\CopyExpenseDayResult;
use App\Expense\Domain\Entity\Expense;
use App\Expense\Domain\Entity\MealExpense;
use App\Expense\Domain\Entity\RemoteWorkExpense;
use App\Expense\Domain\Entity\TollExpense;
use App\Expense\Domain\Entity\TravelExpense;
use App\Expense\Domain\Enum\VehicleType;
use App\Expense\Domain\Exception\EmptySourceDayException;
use App\Expense\Domain\Exception\InvalidCopyRequestException;
use App\Expense\Domain\Repository\ExpenseRepositoryInterface;
use App\Expense\Domain\Service\DayCopyPolicy;
use App\Expense\Domain\ValueObject\ExpenseId;

function copyDayTravel(string $date): TravelExpense
{
    return new TravelExpense(ExpenseId::generate(), 'p1', new DateTimeImmutable($date), 'bureau', 'Paris', 'La Défense', 18.0, 5, true, VehicleType::Car, false);
}

function copyDayToll(string $date): TollExpense
{
    return new TollExpense(ExpenseId::generate(), 'p1', new DateTimeImmutable($date), null, 7.40, 'A6', 'A7');
}

function copyDayMeal(string $date): MealExpense
{
    return new MealExpense(ExpenseId::generate(), 'p1', new DateTimeImmutable($date), null, 14.00, 5.35, 4.50, false);
}

function copyDayRemote(string $date): RemoteWorkExpense
{
    return new RemoteWorkExpense(ExpenseId::generate(), 'p1', new DateTimeImmutable($date), null, 2.70);
}

/**
 * @param Expense[] $source
 * @param Expense[] $existing
 * @param array<int, FiscalConfig> $configs
 *
 * @return array{0: CopyExpenseDayCommandHandler, 1: ArrayObject<int, Expense>, 2: ArrayObject<int, array{string, string}>}
 */
function copyDayHandler(array $source, array $existing = [], array $configs = []): array
{
    $saved = new ArrayObject();
    $periods = new ArrayObject();

    $repository = new class($source, $existing, $saved, $periods) implements ExpenseRepositoryInterface {
        public function __construct(private array $source, private array $existing, private ArrayObject $saved, private ArrayObject $periods)
        {
        }

        public function save(Expense $expense): void
        {
            throw new LogicException('save() par frais : utiliser saveAll().');
        }

        public function saveAll(array $expenses): void
        {
            foreach ($expenses as $expense) {
                $this->saved[] = $expense;
            }
        }

        public function deleteAll(array $expenses): void
        {
        }

        public function findByPersonAndPeriod(string $personId, DateTimeImmutable $from, DateTimeImmutable $to): array
        {
            $this->periods[] = [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];

            return $this->source;
        }

        public function findTypesByPersonAndPeriod(string $personId, DateTimeImmutable $from, DateTimeImmutable $to): array
        {
            $this->periods[] = [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];

            $types = [];
            foreach ($this->existing as $expense) {
                $types[$expense->date()->format('Y-m-d')][] = $expense->type()->value;
            }

            return $types;
        }

        public function delete(Expense $expense): void
        {
        }

        public function findById(ExpenseId $id): ?Expense
        {
            return null;
        }

        public function findByPersonAndYear(string $personId, int $year): array
        {
            return [];
        }

        public function findReceiptPage(string $personId, int $year, int $offset, int $limit, string $status = 'all', string $search = ''): array
        {
            return [];
        }

        public function receiptVaultCounts(string $personId, int $year, string $status = 'all', string $search = ''): array
        {
            return ['total' => 0, 'withReceipt' => 0, 'missing' => 0, 'filtered' => 0];
        }

        public function findByPeriod(DateTimeImmutable $from, DateTimeImmutable $to): array
        {
            return [];
        }

        public function countByPersonId(string $personId): int
        {
            return 0;
        }

        public function findBySeries(string $personId, string $seriesId): array
        {
            return [];
        }
    };

    $fiscal = new class($configs) implements FiscalConfigRepositoryInterface {
        public function __construct(private array $configs)
        {
        }

        public function findByYear(int $year): ?FiscalConfig
        {
            return $this->configs[$year] ?? null;
        }

        public function findAll(): array
        {
            return [];
        }

        public function save(FiscalConfig $config): void
        {
        }
    };

    return [new CopyExpenseDayCommandHandler($repository, $fiscal), $saved, $periods];
}

it('copie chaque frais du jour source sur chaque jour cible', function () {
    [$handler, $saved] = copyDayHandler([copyDayTravel('2026-03-02'), copyDayToll('2026-03-02'), copyDayMeal('2026-03-02')]);

    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03', '2026-03-04']));

    expect($result)->toBeInstanceOf(CopyExpenseDayResult::class)
        ->and($result->created)->toBe(6)
        ->and($result->skipped)->toBe([])
        ->and($saved)->toHaveCount(6)
        ->and(Symfony\Component\Uid\Uuid::isValid($result->seriesId))->toBeTrue();

    $dates = array_map(fn (Expense $e) => $e->date()->format('Y-m-d'), $saved->getArrayCopy());
    expect(array_count_values($dates))->toBe(['2026-03-03' => 3, '2026-03-04' => 3]);
    foreach ($saved as $copy) {
        expect($copy->seriesId())->toBe($result->seriesId);
    }
    expect($result->toArray())->toBe(['seriesId' => $result->seriesId, 'created' => 6, 'skipped' => []]);
});

it('saute un frais du même type déjà présent', function () {
    [$handler, $saved] = copyDayHandler(
        [copyDayTravel('2026-03-02'), copyDayToll('2026-03-02'), copyDayMeal('2026-03-02')],
        [copyDayMeal('2026-03-03')],
    );

    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));

    expect($result->created)->toBe(2)
        ->and($saved)->toHaveCount(2)
        ->and($result->skipped)->toBe([['date' => '2026-03-03', 'type' => 'meal', 'reason' => 'same_type']]);
});

it('saute tout le jour si télétravail contre trajet', function () {
    [$handler, $saved] = copyDayHandler(
        [copyDayTravel('2026-03-02'), copyDayMeal('2026-03-02')],
        [copyDayRemote('2026-03-03')],
    );

    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));

    expect($saved)->toHaveCount(0)
        ->and($result->created)->toBe(0)
        ->and($result->skipped)->toBe([
            ['date' => '2026-03-03', 'type' => 'travel', 'reason' => 'remote_work_conflict'],
            ['date' => '2026-03-03', 'type' => 'meal', 'reason' => 'remote_work_conflict'],
        ]);
});

it('saute tout le jour si trajet contre télétravail', function () {
    [$handler, $saved] = copyDayHandler(
        [copyDayRemote('2026-03-02'), copyDayMeal('2026-03-02')],
        [copyDayTravel('2026-03-03')],
    );

    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));

    expect($saved)->toHaveCount(0)
        ->and($result->skipped)->toBe([
            ['date' => '2026-03-03', 'type' => 'remote_work', 'reason' => 'remote_work_conflict'],
            ['date' => '2026-03-03', 'type' => 'meal', 'reason' => 'remote_work_conflict'],
        ]);
});

it('ne bloque pas un jour sans conflit télétravail/trajet', function () {
    [$handler, $saved] = copyDayHandler(
        [copyDayToll('2026-03-02'), copyDayMeal('2026-03-02')],
        [copyDayRemote('2026-03-03')],
    );

    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));

    expect($result->created)->toBe(2)
        ->and($saved)->toHaveCount(2)
        ->and($result->skipped)->toBe([]);
});

it('copie deux frais du même type dans la source', function () {
    $source = [copyDayToll('2026-03-02'), copyDayToll('2026-03-02')];

    [$handler, $saved] = copyDayHandler($source);
    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));
    expect($result->created)->toBe(2)->and($saved)->toHaveCount(2)->and($result->skipped)->toBe([]);

    [$handler, $saved] = copyDayHandler($source, [copyDayToll('2026-03-03')]);
    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));
    expect($result->created)->toBe(0)
        ->and($saved)->toHaveCount(0)
        ->and($result->skipped)->toBe([
            ['date' => '2026-03-03', 'type' => 'toll', 'reason' => 'same_type'],
            ['date' => '2026-03-03', 'type' => 'toll', 'reason' => 'same_type'],
        ]);
});

it('applique les taux de l\'année cible', function () {
    $source = [copyDayRemote('2025-12-29'), copyDayMeal('2025-12-29')];

    [$handler, $saved] = copyDayHandler($source, [], [2026 => new FiscalConfig(2026, '2.90', '5.60')]);
    $handler(new CopyExpenseDayCommand('p1', '2025-12-29', ['2026-01-05']));
    $remote = array_values(array_filter($saved->getArrayCopy(), fn (Expense $e) => $e instanceof RemoteWorkExpense))[0];
    $meal = array_values(array_filter($saved->getArrayCopy(), fn (Expense $e) => $e instanceof MealExpense))[0];
    expect($remote->amount())->toBe(2.90)->and($meal->homeMealValue())->toBe(5.60);

    [$handler, $saved] = copyDayHandler($source);
    $handler(new CopyExpenseDayCommand('p1', '2025-12-29', ['2026-01-05']));
    $remote = array_values(array_filter($saved->getArrayCopy(), fn (Expense $e) => $e instanceof RemoteWorkExpense))[0];
    $meal = array_values(array_filter($saved->getArrayCopy(), fn (Expense $e) => $e instanceof MealExpense))[0];
    expect($remote->amount())->toBe(2.70)
        ->and($meal->homeMealValue())->toBe(5.35);
});

it('charge les frais existants en une seule requête sur la plage des cibles', function () {
    [$handler, , $periods] = copyDayHandler([copyDayToll('2026-03-02')]);

    $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-10', '2026-03-04', '2026-03-07']));

    expect($periods->getArrayCopy())->toBe([
        ['2026-03-02 00:00:00', '2026-03-02 23:59:59'],
        ['2026-03-04 00:00:00', '2026-03-10 23:59:59'],
    ]);
});

it('ignore la source et les doublons dans les cibles', function () {
    [$handler, $saved] = copyDayHandler([copyDayToll('2026-03-02')]);

    $result = $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03', '2026-03-03', '2026-03-02']));

    expect($result->created)->toBe(1)
        ->and($saved)->toHaveCount(1)
        ->and($saved[0]->date()->format('Y-m-d'))->toBe('2026-03-03');
});

it('refuse un jour source vide', function () {
    [$handler] = copyDayHandler([]);

    $handler(new CopyExpenseDayCommand('p1', '2026-03-02', ['2026-03-03']));
})->throws(EmptySourceDayException::class);

it('refuse des cibles invalides', function (array $targets) {
    [$handler] = copyDayHandler([copyDayToll('2026-03-02')]);

    $handler(new CopyExpenseDayCommand('p1', '2026-03-02', $targets));
})->throws(InvalidCopyRequestException::class)->with([
    'vide' => [[]],
    'mois 13' => [['2026-13-01']],
    'format français' => [['03/03/2026']],
    'jour inexistant' => [['2026-02-30']],
    'trop de dates' => [array_map(fn (int $i) => (new DateTimeImmutable('2027-01-01'))->modify("+$i days")->format('Y-m-d'), range(0, 366))],
]);

it('accepte exactement 366 dates distinctes', function () {
    [$handler] = copyDayHandler([copyDayToll('2026-03-02')]);
    $targets = array_map(fn (int $i) => (new DateTimeImmutable('2027-01-01'))->modify("+$i days")->format('Y-m-d'), range(0, 365));

    expect($handler(new CopyExpenseDayCommand('p1', '2026-03-02', $targets))->created)->toBe(366);
});

it('DayCopyPolicy détermine les frais à sauter', function (array $source, array $existing, array $expected) {
    expect((new DayCopyPolicy())->skipReasons($source, $existing))->toBe($expected);
})->with([
    'aucun conflit' => [['travel', 'toll'], ['meal'], []],
    'même type' => [['travel', 'meal'], ['meal'], ['meal' => 'same_type']],
    'télétravail contre trajet' => [['travel', 'meal'], ['remote_work'], ['travel' => 'remote_work_conflict', 'meal' => 'remote_work_conflict']],
    'trajet contre télétravail' => [['remote_work', 'toll'], ['travel'], ['remote_work' => 'remote_work_conflict', 'toll' => 'remote_work_conflict']],
    'pas de blocage sans trajet' => [['toll', 'meal'], ['remote_work'], []],
]);
