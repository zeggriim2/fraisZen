<?php

declare(strict_types=1);

namespace App\Expense\Domain\Service;

use App\Expense\Domain\Repository\BaremeKilometriqueRepositoryInterface;

final readonly class KilometricAllowanceCalculator
{
    public function __construct(
        private BaremeKilometriqueRepositoryInterface $repository,
    ) {
    }

    /**
     * @return array{car: array<int, array{rate1: float, rate2: float, fixed2: int, rate3: float}>, motorcycle: array<int, array{rate1: float, rate2: float, fixed2: int, rate3: float}>, moped: array{rate1: float, rate2: float, fixed2: int, rate3: float}, electricMultiplier: float}
     */
    private function resolveBareme(int $year): array
    {
        $entity = $this->repository->findByYear($year);
        if (null !== $entity) {
            return $entity->rates();
        }

        return BaremeKilometriqueProvider::forYear($year);
    }

    /**
     * @param array<array-key, array{distanceKm: float, vehiclePower: int|null, vehicleType?: string, isElectric?: bool, ...}> $trips
     */
    public function calculateAnnualDeduction(array $trips, int $year): float
    {
        // Chaque véhicule est arrondi au centime, comme dans le détail affiché : le total en est la somme exacte.
        $total = 0.0;
        foreach ($this->computeBuckets($trips, $year) as $bucket) {
            $total += round($bucket['amount'], 2);
        }

        return round($total, 2);
    }

    /**
     * Détail du calcul par véhicule (un groupe = type, puissance, électrique), tel qu'appliqué par
     * calculateAnnualDeduction : kilométrage annuel cumulé, tranche, taux, forfait et majoration.
     * Source unique des montants affichés, pour que l'interface n'ait aucun calcul à refaire.
     *
     * @param array<array-key, array{distanceKm: float, vehiclePower: int|null, vehicleType?: string, isElectric?: bool, ...}> $trips
     *
     * @return list<array{vehicleType: string, vehiclePower: int, baremePower: int|null, isElectric: bool, totalKm: float, tranche: int, rate: float, fixed: float, electricMultiplier: float, deduction: float}>
     */
    public function breakdown(array $trips, int $year): array
    {
        $result = [];
        foreach ($this->computeBuckets($trips, $year) as $bucket) {
            $result[] = [
                'vehicleType' => $bucket['type'],
                'vehiclePower' => $bucket['power'],
                'baremePower' => $bucket['baremePower'],
                'isElectric' => $bucket['electric'],
                'totalKm' => round($bucket['km'], 2),
                'tranche' => $bucket['tranche'],
                'rate' => $bucket['rate'],
                'fixed' => $bucket['fixed'],
                'electricMultiplier' => $bucket['multiplier'],
                'deduction' => round($bucket['amount'], 2),
            ];
        }

        return $result;
    }

    /**
     * @param array<array-key, array{distanceKm: float, vehiclePower: int|null, vehicleType?: string, isElectric?: bool, ...}> $trips
     *
     * @return list<array{type: string, power: int, baremePower: int|null, electric: bool, km: float, tranche: int, rate: float, fixed: float, multiplier: float, amount: float}>
     */
    private function computeBuckets(array $trips, int $year): array
    {
        /** @var array<string, array{type: string, power: int, electric: bool, km: float}> $buckets */
        $buckets = [];
        foreach ($trips as $trip) {
            $type = $trip['vehicleType'] ?? 'car';
            $power = (int) ($trip['vehiclePower'] ?? 0);
            $electric = (bool) ($trip['isElectric'] ?? false);
            $key = $type.'|'.$power.'|'.($electric ? '1' : '0');
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['type' => $type, 'power' => $power, 'electric' => $electric, 'km' => 0.0];
            }
            $buckets[$key]['km'] += (float) $trip['distanceKm'];
        }

        if ([] === $buckets) {
            return [];
        }

        $bareme = $this->resolveBareme($year);
        $result = [];
        foreach ($buckets as $b) {
            [$baremePower, $rates, $tranche1, $tranche2] = match ($b['type']) {
                'motorcycle' => [$this->motorcycleGroup($b['power']), $bareme['motorcycle'][$this->motorcycleGroup($b['power'])], 3000, 6000],
                'moped' => [null, $bareme['moped'], 3000, 6000],
                default => [$this->carPower($b['power']), $bareme['car'][$this->carPower($b['power'])], 5000, 20000],
            };
            [$tranche, $rate, $fixed] = $this->tranche($rates, $b['km'], $tranche1, $tranche2);
            $multiplier = ($b['electric'] && 'car' === $b['type']) ? $bareme['electricMultiplier'] : 1.0;

            $result[] = $b + [
                'baremePower' => $baremePower,
                'tranche' => $tranche,
                'rate' => $rate,
                'fixed' => $fixed,
                'multiplier' => $multiplier,
                'amount' => ($b['km'] * $rate + $fixed) * $multiplier,
            ];
        }

        return $result;
    }

    private function carPower(int $power): int
    {
        return min(max($power, 3), 7);
    }

    private function motorcycleGroup(int $power): int
    {
        return match (true) {
            $power <= 2 => 1,
            $power <= 5 => 3,
            default => 6,
        };
    }

    /**
     * @param array{rate1: float, rate2: float, fixed2: int, rate3: float} $b
     *
     * @return array{int, float, float} tranche, taux au km, forfait fixe
     */
    private function tranche(array $b, float $km, int $tranche1, int $tranche2): array
    {
        return match (true) {
            $km <= $tranche1 => [1, $b['rate1'], 0.0],
            $km <= $tranche2 => [2, $b['rate2'], (float) $b['fixed2']],
            default => [3, $b['rate3'], 0.0],
        };
    }

    /**
     * @param array<int, array{rate1: float, rate2: float, fixed2: int, rate3: float}> $carBareme
     */
    private function forCar(array $carBareme, int $power, float $km): float
    {
        [, $rate, $fixed] = $this->tranche($carBareme[$this->carPower($power)], $km, 5000, 20000);

        return $km * $rate + $fixed;
    }

    public function calculateForPowerAndDistance(int $vehiclePower, float $totalKm, int $year = 2025): float
    {
        $bareme = $this->resolveBareme($year);

        return $this->forCar($bareme['car'], $vehiclePower, $totalKm);
    }
}
