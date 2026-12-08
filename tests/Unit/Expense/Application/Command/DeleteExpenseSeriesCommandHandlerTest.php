<?php

declare(strict_types=1);

use App\Expense\Application\Command\DeleteExpenseSeries\DeleteExpenseSeriesCommand;
use App\Expense\Application\Command\DeleteExpenseSeries\DeleteExpenseSeriesCommandHandler;
use App\Expense\Domain\Entity\Expense;
use App\Expense\Domain\Entity\RemoteWorkExpense;
use App\Expense\Domain\Repository\ExpenseRepositoryInterface;
use App\Expense\Domain\Repository\ReceiptDocumentRepositoryInterface;
use App\Expense\Domain\ValueObject\ExpenseId;

function deleteSeriesExpense(): RemoteWorkExpense
{
    return new RemoteWorkExpense(ExpenseId::generate(), 'p1', new DateTimeImmutable('2026-03-03'), null, 2.70);
}

/**
 * @param Expense[] $series
 * @param list<string> $matchedIds
 *
 * @return array{0: DeleteExpenseSeriesCommandHandler, 1: ArrayObject<int, Expense>}
 */
function deleteSeriesHandler(array $series, array $matchedIds = []): array
{
    $deleted = new ArrayObject();

    $expenses = test()->createMock(ExpenseRepositoryInterface::class);
    $expenses->method('findBySeries')->willReturn($series);
    $expenses->expects(test()->never())->method('delete');
    $expenses->method('deleteAll')->willReturnCallback(static function (array $batch) use ($deleted): void {
        foreach ($batch as $e) {
            $deleted[] = $e;
        }
    });

    $documents = test()->createMock(ReceiptDocumentRepositoryInterface::class);
    $documents->method('expenseIdsWithMatches')->willReturn($matchedIds);

    return [new DeleteExpenseSeriesCommandHandler($expenses, $documents), $deleted];
}

it('supprime toutes les copies sans justificatif', function () {
    [$handler, $deleted] = deleteSeriesHandler([deleteSeriesExpense(), deleteSeriesExpense(), deleteSeriesExpense()]);

    expect($handler(new DeleteExpenseSeriesCommand('p1', 's1')))->toBe(['deleted' => 3, 'kept' => 0])
        ->and($deleted)->toHaveCount(3);
});

it('conserve une copie avec justificatif', function () {
    $withReceipt = deleteSeriesExpense();
    $withReceipt->setReceipt('t.pdf', 'application/pdf');
    [$handler, $deleted] = deleteSeriesHandler([$withReceipt, deleteSeriesExpense()]);

    expect($handler(new DeleteExpenseSeriesCommand('p1', 's1')))->toBe(['deleted' => 1, 'kept' => 1])
        ->and($deleted)->toHaveCount(1)
        ->and($deleted[0])->not->toBe($withReceipt);
});

it('conserve une copie rapprochée', function () {
    $matched = deleteSeriesExpense();
    [$handler, $deleted] = deleteSeriesHandler([$matched], [$matched->id()->value()]);

    expect($handler(new DeleteExpenseSeriesCommand('p1', 's1')))->toBe(['deleted' => 0, 'kept' => 1])
        ->and($deleted)->toHaveCount(0);
});

it('ne renvoie rien pour une série inconnue ou d\'une autre personne', function () {
    [$handler, $deleted] = deleteSeriesHandler([]);

    expect($handler(new DeleteExpenseSeriesCommand('p1', 'inconnue')))->toBe(['deleted' => 0, 'kept' => 0])
        ->and($deleted)->toHaveCount(0);
});
