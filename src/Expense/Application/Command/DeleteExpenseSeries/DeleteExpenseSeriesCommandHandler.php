<?php

declare(strict_types=1);

namespace App\Expense\Application\Command\DeleteExpenseSeries;

use App\Expense\Domain\Repository\ExpenseRepositoryInterface;
use App\Expense\Domain\Repository\ReceiptDocumentRepositoryInterface;
use App\SharedKernel\Application\Bus\CommandHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class DeleteExpenseSeriesCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private ExpenseRepositoryInterface $expenses,
        private ReceiptDocumentRepositoryInterface $documents,
    ) {
    }

    /**
     * Supprime les copies d'une série, sauf celles qui ont reçu un justificatif ou un rapprochement.
     *
     * @return array{deleted: int, kept: int}
     */
    public function __invoke(DeleteExpenseSeriesCommand $command): array
    {
        $copies = $this->expenses->findBySeries($command->personId, $command->seriesId);
        $matched = array_flip($this->documents->expenseIdsWithMatches(
            array_map(static fn ($expense): string => $expense->id()->value(), $copies),
        ));

        $toDelete = [];
        $kept = 0;
        foreach ($copies as $expense) {
            if (null !== $expense->receiptFilename() || isset($matched[$expense->id()->value()])) {
                ++$kept;

                continue;
            }
            $toDelete[] = $expense;
        }
        $this->expenses->deleteAll($toDelete);

        return ['deleted' => count($toDelete), 'kept' => $kept];
    }
}
