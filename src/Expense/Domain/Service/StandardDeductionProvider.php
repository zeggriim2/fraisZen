<?php

declare(strict_types=1);

namespace App\Expense\Domain\Service;

/**
 * Déduction forfaitaire de 10 % pour frais professionnels (art. 83, 3° du CGI) : 10 % du salaire
 * net imposable, bornée par un minimum et un maximum par salarié, revalorisés chaque année.
 *
 * Sert à comparer les frais réels au forfait. Pour une année pas encore publiée, on reprend les
 * bornes de la dernière année connue ; pour une année antérieure à 2021, celles de 2021. Dans les
 * deux cas, referenceYear diffère de l'année demandée.
 */
final class StandardDeductionProvider
{
    public const RATE = 0.10;

    /** @var array<int, array{minimum: int, maximum: int}> Bornes par année de revenus. */
    private const BOUNDS = [
        2021 => ['minimum' => 448, 'maximum' => 12829],
        2022 => ['minimum' => 472, 'maximum' => 13522],
        2023 => ['minimum' => 495, 'maximum' => 14171],
        2024 => ['minimum' => 504, 'maximum' => 14426],
        2025 => ['minimum' => 509, 'maximum' => 14555],
    ];

    /**
     * @return array{rate: float, minimum: int, maximum: int, referenceYear: int}
     */
    public static function forYear(int $year): array
    {
        $known = array_keys(self::BOUNDS);
        $referenceYear = match (true) {
            isset(self::BOUNDS[$year]) => $year,
            $year > max($known) => max($known),
            default => min($known),
        };

        return ['rate' => self::RATE] + self::BOUNDS[$referenceYear] + ['referenceYear' => $referenceYear];
    }
}
