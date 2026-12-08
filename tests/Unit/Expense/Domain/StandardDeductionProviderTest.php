<?php

declare(strict_types=1);

use App\Expense\Domain\Service\StandardDeductionProvider;

it('donne les bornes de la déduction de 10 % pour une année publiée', function () {
    expect(StandardDeductionProvider::forYear(2024))->toBe([
        'rate' => 0.10,
        'minimum' => 504,
        'maximum' => 14426,
        'referenceYear' => 2024,
    ]);
});

it('reprend la dernière année connue pour une année pas encore publiée', function () {
    $bounds = StandardDeductionProvider::forYear(2030);

    expect($bounds['referenceYear'])->toBe(2025)
        ->and($bounds['maximum'])->toBe(14555);
});

it('reprend la première année connue pour une année plus ancienne', function () {
    expect(StandardDeductionProvider::forYear(2015)['referenceYear'])->toBe(2021);
});
