<?php

declare(strict_types=1);

namespace App\Expense\Domain\Repository;

use App\Expense\Domain\Entity\Expense;
use App\Expense\Domain\ValueObject\ExpenseId;

interface ExpenseRepositoryInterface
{
    public function save(Expense $expense): void;

    public function delete(Expense $expense): void;

    /**
     * Persiste tous les frais en un seul flush (no-op si vide).
     *
     * @param Expense[] $expenses
     */
    public function saveAll(array $expenses): void;

    /**
     * Supprime tous les frais en un seul flush (no-op si vide).
     *
     * @param Expense[] $expenses
     */
    public function deleteAll(array $expenses): void;

    /**
     * Types de frais existants par jour sur la période (sans hydrater les entités).
     *
     * @return array<string, list<string>> Y-m-d => valeurs d'ExpenseType
     */
    public function findTypesByPersonAndPeriod(string $personId, \DateTimeImmutable $from, \DateTimeImmutable $to): array;

    public function findById(ExpenseId $id): ?Expense;

    /** @return Expense[] */
    public function findByPersonAndPeriod(string $personId, \DateTimeImmutable $from, \DateTimeImmutable $to): array;

    /** @return Expense[] */
    public function findByPersonAndYear(string $personId, int $year): array;

    /** @return Expense[] */
    public function findReceiptPage(
        string $personId,
        int $year,
        int $offset,
        int $limit,
        string $status = 'all',
        string $search = '',
    ): array;

    /** @return array{total: int, withReceipt: int, missing: int, filtered: int} */
    public function receiptVaultCounts(string $personId, int $year, string $status = 'all', string $search = ''): array;

    /** @return Expense[] */
    public function findByPeriod(\DateTimeImmutable $from, \DateTimeImmutable $to): array;

    public function countByPersonId(string $personId): int;

    /** @return list<Expense> */
    public function findBySeries(string $personId, string $seriesId): array;
}
