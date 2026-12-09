<?php

declare(strict_types=1);

namespace App\Expense\Infrastructure\Http;

use App\Admin\Domain\Repository\FiscalConfigRepositoryInterface;
use App\Auth\Domain\Entity\User;
use App\Expense\Application\Command\BulkCreateTravelExpense\BulkCreateTravelExpenseCommand;
use App\Expense\Application\Command\CopyExpenseDay\CopyExpenseDayCommand;
use App\Expense\Application\Command\CopyExpenseDay\CopyExpenseDayResult;
use App\Expense\Application\Command\CreateMealExpense\CreateMealExpenseCommand;
use App\Expense\Application\Command\CreateParkingExpense\CreateParkingExpenseCommand;
use App\Expense\Application\Command\CreateRemoteWorkExpense\CreateRemoteWorkExpenseCommand;
use App\Expense\Application\Command\CreateTollExpense\CreateTollExpenseCommand;
use App\Expense\Application\Command\CreateTravelExpense\CreateTravelExpenseCommand;
use App\Expense\Application\Command\DeleteExpense\DeleteExpenseCommand;
use App\Expense\Application\Command\DeleteExpenseSeries\DeleteExpenseSeriesCommand;
use App\Expense\Application\Command\UpdateExpense\UpdateExpenseCommand;
use App\Expense\Application\Export\SummaryExporterRegistry;
use App\Expense\Application\Query\GetExpensesByPeriod\GetExpensesByPeriodQuery;
use App\Expense\Application\Query\GetExpensesSummary\GetExpensesSummaryQuery;
use App\Expense\Domain\Enum\DeclarationTaxCase;
use App\Expense\Domain\Exception\InvalidCopyRequestException;
use App\Person\Domain\Repository\PersonRepositoryInterface;
use App\Person\Domain\ValueObject\PersonId;
use App\SharedKernel\Application\Bus\CommandBusInterface;
use App\SharedKernel\Application\Bus\QueryBusInterface;
use App\SharedKernel\Infrastructure\Security\OwnershipGuardInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/expenses', name: 'expense_')]
final class ExpenseController extends AbstractController
{
    private const FALLBACK_HOME_MEAL_VALUE = 5.35;
    private const FALLBACK_DAILY_ALLOWANCE = 2.70;

    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly FiscalConfigRepositoryInterface $fiscalConfigRepository,
        private readonly SummaryExporterRegistry $exporters,
        private readonly PersonRepositoryInterface $personRepository,
        private readonly OwnershipGuardInterface $ownershipGuard,
    ) {
    }

    #[Route('/fiscal-config/{year}', name: 'fiscalconfig', requirements: ['year' => '\d{4}'], methods: [Request::METHOD_GET])]
    public function fiscalConfig(int $year): JsonResponse
    {
        $config = $this->fiscalConfigRepository->findByYear($year);

        return $this->json([
            'year' => $year,
            'remoteWorkDailyAllowance' => $config?->remoteWorkDailyAllowance() ?? self::FALLBACK_DAILY_ALLOWANCE,
            'homeMealValue' => $config?->homeMealValue() ?? self::FALLBACK_HOME_MEAL_VALUE,
        ]);
    }

    #[Route('', name: 'list', methods: [Request::METHOD_GET])]
    public function list(Request $request): JsonResponse
    {
        $from = $request->query->get('from', date('Y-m-01'));
        $to = $request->query->get('to', date('Y-m-t'));
        $personId = $request->query->get('personId') ?: null;
        $userId = $this->currentUserId();

        if (null !== $personId) {
            $this->ownershipGuard->assertPersonBelongsToUser($personId, $userId);

            return $this->json($this->queryBus->ask(new GetExpensesByPeriodQuery($from, $to, $personId)));
        }

        $expenses = [];
        foreach ($this->personRepository->findAllByUserId($userId) as $person) {
            $expenses = array_merge(
                $expenses,
                $this->queryBus->ask(new GetExpensesByPeriodQuery($from, $to, $person->id()->value())),
            );
        }
        usort($expenses, static fn (array $a, array $b) => ($a['date'] ?? '') <=> ($b['date'] ?? ''));

        return $this->json($expenses);
    }

    #[Route('/summary/pdf', name: 'summaryPdf', methods: [Request::METHOD_GET])]
    public function summaryPdf(Request $request): Response
    {
        $personId = $request->query->get('personId', '');
        $year = (int) $request->query->get('year', (int) date('Y'));

        if (empty($personId)) {
            return new Response('personId is required', Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser($personId, $this->currentUserId());

        $data = $this->queryBus->ask(new GetExpensesSummaryQuery($personId, $year));
        $person = $this->personRepository->findById(PersonId::fromString($personId));
        $data = $this->withDeclarationContext($data, $person?->fullName() ?? '', (string) $request->query->get('taxCase', DeclarationTaxCase::DeclarantOne->value));
        $result = $this->exporters->get('pdf')->export($data, $year);

        return new Response($result->content, Response::HTTP_OK, [
            'Content-Type' => $result->mimeType,
            'Content-Disposition' => 'attachment; filename="'.$result->filename.'"',
        ]);
    }

    #[Route('/summary/csv', name: 'summaryCsv', methods: [Request::METHOD_GET])]
    public function summaryCsv(Request $request): Response
    {
        $personId = $request->query->get('personId', '');
        $year = (int) $request->query->get('year', (int) date('Y'));

        if (empty($personId)) {
            return new Response('personId is required', Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser($personId, $this->currentUserId());

        $data = $this->queryBus->ask(new GetExpensesSummaryQuery($personId, $year));
        $person = $this->personRepository->findById(PersonId::fromString($personId));
        $data = $this->withDeclarationContext($data, $person?->fullName() ?? '', (string) $request->query->get('taxCase', DeclarationTaxCase::DeclarantOne->value));
        $result = $this->exporters->get('csv')->export($data, $year);

        return new Response($result->content, Response::HTTP_OK, [
            'Content-Type' => $result->mimeType,
            'Content-Disposition' => 'attachment; filename="'.$result->filename.'"',
        ]);
    }

    #[Route('/summary', name: 'summary', methods: [Request::METHOD_GET])]
    public function summary(Request $request): JsonResponse
    {
        $personId = $request->query->get('personId', '');
        $year = (int) $request->query->get('year', (int) date('Y'));

        if (empty($personId)) {
            return $this->json(['error' => 'personId is required'], Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser($personId, $this->currentUserId());

        return $this->json($this->queryBus->ask(new GetExpensesSummaryQuery($personId, $year)));
    }

    #[Route('', name: 'create', methods: [Request::METHOD_POST])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $type = $data['type'] ?? '';

        if (empty($data['personId'])) {
            return $this->json(['error' => 'personId is required'], Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser((string) $data['personId'], $this->currentUserId());

        try {
            $command = match ($type) {
                'travel' => new CreateTravelExpenseCommand(
                    personId: $data['personId'],
                    date: $data['date'],
                    distanceKm: (float) $data['distanceKm'],
                    vehiclePower: isset($data['vehiclePower']) ? (int) $data['vehiclePower'] : null,
                    departure: $data['departure'] ?? null,
                    arrival: $data['arrival'] ?? null,
                    description: $data['description'] ?? null,
                    roundTrip: (bool) ($data['roundTrip'] ?? false),
                    vehicleType: $data['vehicleType'] ?? 'car',
                    isElectric: (bool) ($data['isElectric'] ?? false),
                ),
                'remote_work' => new CreateRemoteWorkExpenseCommand(
                    personId: $data['personId'],
                    date: $data['date'],
                    description: $data['description'] ?? null,
                ),
                'toll' => new CreateTollExpenseCommand(
                    personId: $data['personId'],
                    date: $data['date'],
                    amount: (float) $data['amount'],
                    departure: $data['departure'] ?? null,
                    arrival: $data['arrival'] ?? null,
                    description: $data['description'] ?? null,
                ),
                'meal' => new CreateMealExpenseCommand(
                    personId: $data['personId'],
                    date: $data['date'],
                    mealAmount: (float) ($data['mealAmount'] ?? 0),
                    description: $data['description'] ?? null,
                    employerTicketContribution: (float) ($data['employerTicketContribution'] ?? 0),
                    withoutReceipt: (bool) ($data['withoutReceipt'] ?? false),
                ),
                'parking' => new CreateParkingExpenseCommand(
                    personId: $data['personId'],
                    date: $data['date'],
                    amount: (float) ($data['amount'] ?? 0),
                    location: $data['location'] ?? null,
                    description: $data['description'] ?? null,
                ),
                default => throw new \InvalidArgumentException(sprintf('Unknown expense type "%s"', $type)),
            };
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $id = $this->commandBus->dispatch($command);

        return $this->json(['id' => $id], Response::HTTP_CREATED);
    }

    #[Route('/bulk-travel', name: 'bulk_travel', methods: [Request::METHOD_POST])]
    public function bulkTravel(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $dates = $data['dates'] ?? [];

        if (empty($dates) || !\is_array($dates)) {
            return $this->json(['error' => 'dates array is required'], Response::HTTP_BAD_REQUEST);
        }

        if (empty($data['personId'])) {
            return $this->json(['error' => 'personId is required'], Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser((string) $data['personId'], $this->currentUserId());

        $count = $this->commandBus->dispatch(new BulkCreateTravelExpenseCommand(
            personId: $data['personId'],
            dates: array_values(array_filter($dates, static fn ($d) => \is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d))),
            distanceKm: (float) ($data['distanceKm'] ?? 0),
            vehiclePower: isset($data['vehiclePower']) ? (int) $data['vehiclePower'] : null,
            departure: $data['departure'] ?? null,
            arrival: $data['arrival'] ?? null,
            description: $data['description'] ?? null,
            roundTrip: (bool) ($data['roundTrip'] ?? false),
            vehicleType: $data['vehicleType'] ?? 'car',
            isElectric: (bool) ($data['isElectric'] ?? false),
        ));

        return $this->json(['created' => $count], Response::HTTP_CREATED);
    }

    #[Route('/copy-day', name: 'copy_day', methods: [Request::METHOD_POST])]
    public function copyDay(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        if (empty($data['personId']) || !\is_string($data['personId'])) {
            return $this->json(['error' => 'personId is required'], Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser($data['personId'], $this->currentUserId());

        $targetDates = $data['targetDates'] ?? [];
        if (!\is_string($data['sourceDate'] ?? null) || !\is_array($targetDates)) {
            return $this->json(['error' => 'sourceDate and targetDates are required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            /** @var CopyExpenseDayResult $result */
            $result = $this->commandBus->dispatch(new CopyExpenseDayCommand(
                personId: $data['personId'],
                sourceDate: $data['sourceDate'],
                targetDates: array_values(array_filter($targetDates, static fn ($d) => \is_string($d))),
            ));
        } catch (InvalidCopyRequestException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($result->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/series/{seriesId}', name: 'delete_series', requirements: ['seriesId' => Requirement::UUID_V4], methods: [Request::METHOD_DELETE])]
    public function deleteSeries(string $seriesId, Request $request): JsonResponse
    {
        $personId = (string) $request->query->get('personId', '');
        if ('' === $personId) {
            return $this->json(['error' => 'personId is required'], Response::HTTP_BAD_REQUEST);
        }
        $this->ownershipGuard->assertPersonBelongsToUser($personId, $this->currentUserId());

        return $this->json($this->commandBus->dispatch(new DeleteExpenseSeriesCommand($personId, $seriesId)));
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => Requirement::UUID_V4], methods: [Request::METHOD_PATCH])]
    public function update(string $id, Request $request): JsonResponse
    {
        $fields = json_decode($request->getContent(), true) ?? [];
        $this->ownershipGuard->assertExpenseBelongsToUser($id, $this->currentUserId());

        $this->commandBus->dispatch(new UpdateExpenseCommand($id, $fields));

        return $this->json(['success' => true]);
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => Requirement::UUID_V4], methods: [Request::METHOD_DELETE])]
    public function delete(string $id): JsonResponse
    {
        $this->ownershipGuard->assertExpenseBelongsToUser($id, $this->currentUserId());

        $this->commandBus->dispatch(new DeleteExpenseCommand($id));

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function currentUserId(): string
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user->id()->value();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function withDeclarationContext(array $data, string $personName, string $taxCase): array
    {
        $taxCase = DeclarationTaxCase::tryFrom(strtoupper(trim($taxCase)))
            ?? DeclarationTaxCase::DeclarantOne;

        $total = (float) ($data['total'] ?? 0);
        $year = (int) ($data['year'] ?? date('Y'));
        $data['personName'] = $personName;
        $data['taxCase'] = $taxCase->value;
        $data['declarationText'] = sprintf(
            'Frais réels de %s pour les revenus %d : %s € à reporter en case %s. Le détail des frais professionnels et des calculs figure dans ce dossier.',
            $personName,
            $year,
            number_format($total, 2, ',', ' '),
            $taxCase->value,
        );

        return $data;
    }
}
