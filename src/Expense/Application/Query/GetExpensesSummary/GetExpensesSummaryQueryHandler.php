<?php

declare(strict_types=1);

namespace App\Expense\Application\Query\GetExpensesSummary;

use App\Admin\Domain\Repository\FiscalConfigRepositoryInterface;
use App\Expense\Domain\Entity\MealExpense;
use App\Expense\Domain\Entity\ParkingExpense;
use App\Expense\Domain\Entity\RemoteWorkExpense;
use App\Expense\Domain\Entity\TollExpense;
use App\Expense\Domain\Entity\TravelExpense;
use App\Expense\Domain\Repository\ExpenseRepositoryInterface;
use App\Expense\Domain\Service\KilometricAllowanceCalculator;
use App\Expense\Domain\Service\StandardDeductionProvider;
use App\SharedKernel\Application\Bus\QueryHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final readonly class GetExpensesSummaryQueryHandler implements QueryHandlerInterface
{
    private const FALLBACK_DAILY_ALLOWANCE = 2.70;
    private const FALLBACK_HOME_MEAL_VALUE = 5.35;

    public function __construct(
        private ExpenseRepositoryInterface $repository,
        private KilometricAllowanceCalculator $calculator,
        private FiscalConfigRepositoryInterface $fiscalConfigRepository,
    ) {
    }

    /** @return array<string, mixed> */
    public function __invoke(GetExpensesSummaryQuery $query): array
    {
        $expenses = $this->repository->findByPersonAndYear($query->personId, $query->year);

        $trips = [];
        $remoteWorkDays = 0;
        $tollTotal = 0.0;
        $mealEntries = [];
        $parkingTotal = 0.0;

        foreach ($expenses as $expense) {
            if ($expense instanceof TravelExpense) {
                $trips[] = [
                    'distanceKm' => $expense->effectiveDistanceKm(),
                    'vehiclePower' => $expense->vehiclePower(),
                    'vehicleType' => $expense->vehicleType()->value,
                    'isElectric' => $expense->isElectric(),
                    'date' => $expense->date()->format('Y-m-d'),
                    'departure' => $expense->departure(),
                    'arrival' => $expense->arrival(),
                    'description' => $expense->description(),
                    'roundTrip' => $expense->roundTrip(),
                ];
            } elseif ($expense instanceof RemoteWorkExpense) {
                ++$remoteWorkDays;
            } elseif ($expense instanceof TollExpense) {
                $tollTotal += $expense->amount();
            } elseif ($expense instanceof MealExpense) {
                $mealEntries[] = $expense->amount();
            } elseif ($expense instanceof ParkingExpense) {
                $parkingTotal += $expense->amount();
            }
        }

        $fiscalConfig = $this->fiscalConfigRepository->findByYear($query->year);
        $dailyAllowance = $fiscalConfig?->remoteWorkDailyAllowance() ?? self::FALLBACK_DAILY_ALLOWANCE;
        $homeMealValue = $fiscalConfig?->homeMealValue() ?? self::FALLBACK_HOME_MEAL_VALUE;

        usort($trips, static fn (array $a, array $b) => $a['date'] <=> $b['date']);

        $breakdown = $this->calculator->breakdown($trips, $query->year);
        $travelDeduction = $this->calculator->calculateAnnualDeduction($trips, $query->year);
        $remoteWorkDeduction = round((float) $remoteWorkDays * $dailyAllowance, 2);
        $mealDeduction = round(array_sum($mealEntries), 2);

        $trips = $this->addPerTripDeduction($trips, $breakdown);

        return [
            'personId' => $query->personId,
            'year' => $query->year,
            'travel' => [
                'trips' => $trips,
                'totalKm' => array_sum(array_column($trips, 'distanceKm')),
                'deduction' => $travelDeduction,
                'breakdown' => $breakdown,
            ],
            'remoteWork' => [
                'days' => $remoteWorkDays,
                'dailyAllowance' => $dailyAllowance,
                'deduction' => $remoteWorkDeduction,
            ],
            'toll' => [
                'entries' => count(array_filter($expenses, fn ($e) => $e instanceof TollExpense)),
                'deduction' => round($tollTotal, 2),
            ],
            'meal' => [
                'entries' => count($mealEntries),
                'homeMealValue' => $homeMealValue,
                'deduction' => $mealDeduction,
            ],
            'parking' => [
                'entries' => count(array_filter($expenses, fn ($e) => $e instanceof ParkingExpense)),
                'deduction' => round($parkingTotal, 2),
            ],
            'total' => round($travelDeduction + $remoteWorkDeduction + $tollTotal + $mealDeduction + $parkingTotal, 2),
            'standardDeduction' => StandardDeductionProvider::forYear($query->year),
        ];
    }

    /**
     * Répartit la déduction de chaque véhicule entre ses trajets, au prorata des kilomètres.
     *
     * @param array<array-key, array{distanceKm: float, vehiclePower: int|null, vehicleType?: string, isElectric?: bool, ...}> $trips
     * @param list<array{vehicleType: string, vehiclePower: int, isElectric: bool, totalKm: float, deduction: float, ...}>     $breakdown
     *
     * @return list<array{distanceKm: float, vehiclePower: int|null, vehicleType?: string, isElectric?: bool, deduction: float, ...}>
     */
    private function addPerTripDeduction(array $trips, array $breakdown): array
    {
        $byVehicle = [];
        foreach ($breakdown as $bucket) {
            $byVehicle[self::vehicleKey($bucket['vehicleType'], $bucket['vehiclePower'], $bucket['isElectric'])] = $bucket;
        }

        $result = [];
        foreach ($trips as $trip) {
            $bucket = $byVehicle[self::vehicleKey($trip['vehicleType'] ?? 'car', (int) ($trip['vehiclePower'] ?? 0), (bool) ($trip['isElectric'] ?? false))] ?? null;
            $trip['deduction'] = null !== $bucket && $bucket['totalKm'] > 0
                ? round((float) $trip['distanceKm'] / $bucket['totalKm'] * $bucket['deduction'], 2)
                : 0.0;
            $result[] = $trip;
        }

        return $result;
    }

    private static function vehicleKey(string $type, int $power, bool $electric): string
    {
        return $type.'|'.$power.'|'.($electric ? '1' : '0');
    }
}
