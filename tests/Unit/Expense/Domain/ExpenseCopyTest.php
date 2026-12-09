<?php

declare(strict_types=1);

use App\Expense\Domain\Entity\MealExpense;
use App\Expense\Domain\Entity\ParkingExpense;
use App\Expense\Domain\Entity\RemoteWorkExpense;
use App\Expense\Domain\Entity\TollExpense;
use App\Expense\Domain\Entity\TravelExpense;
use App\Expense\Domain\Enum\VehicleType;
use App\Expense\Domain\ValueObject\ExpenseCopyRates;
use App\Expense\Domain\ValueObject\ExpenseId;

const EXPENSE_COPY_TEST_SERIES = '0b0d6c1e-9a7f-4a8e-9a54-2f8f3c1d7e10';

function expenseCopyTestRates(): ExpenseCopyRates
{
    return new ExpenseCopyRates(2.90, 5.60);
}

function expenseCopyTestDate(): DateTimeImmutable
{
    return new DateTimeImmutable('2026-01-12');
}

it('copie un trajet avec tous ses champs', function () {
    $source = new TravelExpense(
        ExpenseId::generate(), 'person-1', new DateTimeImmutable('2026-01-05'), 'bureau',
        'Paris', 'La Défense', 18.0, 5, true, VehicleType::Car, true,
    );

    $copy = $source->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());

    expect($copy)->toBeInstanceOf(TravelExpense::class)
        ->and($copy->personId())->toBe('person-1')
        ->and($copy->departure())->toBe('Paris')
        ->and($copy->arrival())->toBe('La Défense')
        ->and($copy->distanceKm())->toBe(18.0)
        ->and($copy->vehiclePower())->toBe(5)
        ->and($copy->roundTrip())->toBeTrue()
        ->and($copy->vehicleType())->toBe(VehicleType::Car)
        ->and($copy->isElectric())->toBeTrue()
        ->and($copy->description())->toBe('bureau')
        ->and($copy->date()->format('Y-m-d'))->toBe('2026-01-12')
        ->and($copy->seriesId())->toBe(EXPENSE_COPY_TEST_SERIES)
        ->and($copy->id()->value())->not->toBe($source->id()->value());
});

it('copie un péage, un parking et un repas avec leurs champs', function () {
    $toll = new TollExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2026-01-05'), 'a', 7.40, 'A6', 'A7');
    $parking = new ParkingExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2026-01-05'), 'b', 12.00, 'Gare');
    $meal = new MealExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2026-01-05'), 'c', 14.00, 5.35, 4.50, false);

    $tollCopy = $toll->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());
    $parkingCopy = $parking->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());
    $mealCopy = $meal->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());

    expect($tollCopy->amount())->toBe(7.40)
        ->and($tollCopy->departure())->toBe('A6')
        ->and($tollCopy->arrival())->toBe('A7')
        ->and($tollCopy->description())->toBe('a')
        ->and($parkingCopy->parkingAmount())->toBe(12.00)
        ->and($parkingCopy->location())->toBe('Gare')
        ->and($parkingCopy->description())->toBe('b')
        ->and($mealCopy->mealAmount())->toBe(14.00)
        ->and($mealCopy->employerTicketContribution())->toBe(4.50)
        ->and($mealCopy->withoutReceipt())->toBeFalse()
        ->and($mealCopy->description())->toBe('c');
});

it('applique les taux fournis au télétravail et au repas', function () {
    $remote = new RemoteWorkExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2025-01-05'), null, 2.70);
    $meal = new MealExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2025-01-05'), null, 14.00, 5.35);

    $remoteCopy = $remote->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());
    $mealCopy = $meal->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());

    expect($remoteCopy->amount())->toBe(2.90)
        ->and($mealCopy->homeMealValue())->toBe(5.60);
});

it('ne copie pas le justificatif', function () {
    $source = new ParkingExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2026-01-05'), null, 12.00, 'Gare');
    $source->setReceipt('a.pdf', 'application/pdf');
    $source->setReceiptMetadata(str_repeat('a', 64), ['k' => 1], new DateTimeImmutable());

    $copy = $source->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());

    expect($copy->receiptFilename())->toBeNull()
        ->and($copy->receiptMimeType())->toBeNull()
        ->and($copy->receiptSha256())->toBeNull()
        ->and($copy->receiptOcrData())->toBeNull()
        ->and($copy->receiptUploadedAt())->toBeNull();
});

it('laisse la source intacte et sans série', function () {
    $source = new TollExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2026-01-05'), null, 7.40, 'A6', 'A7');

    $source->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());

    expect($source->seriesId())->toBeNull()
        ->and($source->date()->format('Y-m-d'))->toBe('2026-01-05');
});

it('expose seriesId dans toArray', function () {
    $source = new RemoteWorkExpense(ExpenseId::generate(), 'p', new DateTimeImmutable('2026-01-05'), null);

    $copy = $source->copyTo(ExpenseId::generate(), expenseCopyTestDate(), EXPENSE_COPY_TEST_SERIES, expenseCopyTestRates());

    expect($copy->toArray()['seriesId'])->toBe(EXPENSE_COPY_TEST_SERIES)
        ->and($source->toArray())->toHaveKey('seriesId')
        ->and($source->toArray()['seriesId'])->toBeNull();
});
