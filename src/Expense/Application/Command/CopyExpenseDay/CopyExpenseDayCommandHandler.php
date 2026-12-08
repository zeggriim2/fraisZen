<?php

declare(strict_types=1);

namespace App\Expense\Application\Command\CopyExpenseDay;

use App\Admin\Domain\Repository\FiscalConfigRepositoryInterface;
use App\Expense\Domain\Exception\EmptySourceDayException;
use App\Expense\Domain\Exception\InvalidCopyRequestException;
use App\Expense\Domain\Repository\ExpenseRepositoryInterface;
use App\Expense\Domain\Service\DayCopyPolicy;
use App\Expense\Domain\ValueObject\ExpenseCopyRates;
use App\Expense\Domain\ValueObject\ExpenseId;
use App\SharedKernel\Application\Bus\CommandHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class CopyExpenseDayCommandHandler implements CommandHandlerInterface
{
    private const MAX_TARGET_DATES = 366;
    private const FALLBACK_DAILY_ALLOWANCE = 2.70;
    private const FALLBACK_HOME_MEAL_VALUE = 5.35;

    public function __construct(
        private ExpenseRepositoryInterface $repository,
        private FiscalConfigRepositoryInterface $fiscalConfigRepository,
        private DayCopyPolicy $policy = new DayCopyPolicy(),
    ) {
    }

    public function __invoke(CopyExpenseDayCommand $command): CopyExpenseDayResult
    {
        $source = $this->parseDate($command->sourceDate);
        $targets = $this->normalizeTargets($command->targetDates, $command->sourceDate);

        $sourceExpenses = $this->repository->findByPersonAndPeriod(
            $command->personId,
            $source,
            $source->setTime(23, 59, 59),
        );
        if ([] === $sourceExpenses) {
            throw EmptySourceDayException::onDate($command->sourceDate);
        }
        $sourceTypes = array_map(static fn ($expense) => $expense->type()->value, $sourceExpenses);

        $existingByDate = [];
        foreach ($this->repository->findByPersonAndPeriod(
            $command->personId,
            $targets[array_key_first($targets)],
            $targets[array_key_last($targets)]->setTime(23, 59, 59),
        ) as $existing) {
            $existingByDate[$existing->date()->format('Y-m-d')][] = $existing->type()->value;
        }

        $seriesId = Uuid::v4()->toRfc4122();
        $ratesByYear = [];
        $created = 0;
        $skipped = [];

        foreach ($targets as $key => $target) {
            $reasons = $this->policy->skipReasons($sourceTypes, $existingByDate[$key] ?? []);
            $rates = $ratesByYear[$target->format('Y')] ??= $this->ratesFor((int) $target->format('Y'));

            foreach ($sourceExpenses as $expense) {
                $type = $expense->type()->value;
                if (isset($reasons[$type])) {
                    $skipped[] = ['date' => $key, 'type' => $type, 'reason' => $reasons[$type]];
                    continue;
                }

                $this->repository->save($expense->copyTo(ExpenseId::generate(), $target, $seriesId, $rates));
                ++$created;
            }
        }

        return new CopyExpenseDayResult($seriesId, $created, $skipped);
    }

    /**
     * @param string[] $dates
     *
     * @return array<string, \DateTimeImmutable> triées chronologiquement, indexées par Y-m-d
     */
    private function normalizeTargets(array $dates, string $sourceDate): array
    {
        $targets = [];
        foreach ($dates as $date) {
            $targets[$date] = $this->parseDate($date);
        }
        unset($targets[$sourceDate]);

        if ([] === $targets) {
            throw new InvalidCopyRequestException('Aucun jour cible à copier.');
        }
        if (count($targets) > self::MAX_TARGET_DATES) {
            throw new InvalidCopyRequestException(sprintf('Pas plus de %d jours cibles à la fois.', self::MAX_TARGET_DATES));
        }

        ksort($targets);

        return $targets;
    }

    private function parseDate(mixed $value): \DateTimeImmutable
    {
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (false === $date || $date->format('Y-m-d') !== $value) {
            throw new InvalidCopyRequestException('Date invalide, format attendu : AAAA-MM-JJ.');
        }

        return $date;
    }

    private function ratesFor(int $year): ExpenseCopyRates
    {
        $config = $this->fiscalConfigRepository->findByYear($year);

        return new ExpenseCopyRates(
            $config?->remoteWorkDailyAllowance() ?? self::FALLBACK_DAILY_ALLOWANCE,
            $config?->homeMealValue() ?? self::FALLBACK_HOME_MEAL_VALUE,
        );
    }
}
