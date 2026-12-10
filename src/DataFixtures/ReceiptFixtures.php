<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Expense\Application\Receipt\ReceiptStorageInterface;
use App\Expense\Domain\Entity\ParkingExpense;
use App\Expense\Domain\Entity\ReceiptDocument;
use App\Expense\Domain\Entity\ReceiptLine;
use App\Expense\Domain\Entity\ReceiptMatch;
use App\Expense\Domain\Entity\TollExpense;
use App\Expense\Domain\Enum\ReceiptMatchStatus;
use App\Person\Domain\Entity\Person;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Justificatifs de démonstration d'Alice (PDF fictifs versionnés dans src/DataFixtures/files/) :
 *   - une facture de péage « Autoroutes Exemple » analysée : 3 passages en mars 2025,
 *     le 1er rapproché (confirmé), le 2e proposé, le 3e sans rapprochement ;
 *   - un ticket de parking attaché directement à la dépense de parking de référence.
 */
class ReceiptFixtures extends Fixture implements DependentFixtureInterface
{
    private const FILES_DIR = __DIR__.'/files';

    public function __construct(private readonly ReceiptStorageInterface $storage)
    {
    }

    public function getDependencies(): array
    {
        return [ExpenseFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $person = $this->getReference(PersonFixtures::ALICE_PERSON_REF, Person::class);
        $personId = $person->id()->value();

        $toll = $this->getReference(ExpenseFixtures::ALICE_TOLL_2025_03_REF, TollExpense::class);
        $suggestedToll = $this->getReference(ExpenseFixtures::ALICE_TOLL_2025_03_SUGGESTED_REF, TollExpense::class);
        $parking = $this->getReference(ExpenseFixtures::ALICE_PARKING_REF, ParkingExpense::class);

        $this->loadTollInvoice($manager, $personId, $toll->id()->value(), $suggestedToll->id()->value());
        $this->loadParkingTicket($manager, $parking);
        $manager->flush();
    }

    private function loadTollInvoice(ObjectManager $manager, string $personId, string $tollId, string $suggestedTollId): void
    {
        $filename = 'facture-peage-exemple.pdf';
        $sha256 = $this->sha256($filename);

        $document = new ReceiptDocument($personId, $filename, 'application/pdf', $sha256);
        $this->storeCopy($document->id(), $filename);
        $document->completeAnalysis([
            'supplier' => 'Autoroutes Exemple',
            'invoiceNumber' => 'AE-2025-03-0001',
            'invoiceDate' => new \DateTimeImmutable('2025-03-31'),
            'periodStart' => new \DateTimeImmutable('2025-03-01'),
            'periodEnd' => new \DateTimeImmutable('2025-03-31'),
            'totalAmount' => 18.00,
        ]);
        // La liste des justificatifs est filtrée par année d'import : on date l'import de la
        // facture (31 mars 2025) pour qu'elle apparaisse dans l'année de démonstration.
        (new \ReflectionProperty($document, 'createdAt'))->setValue($document, new \DateTimeImmutable('2025-03-31 09:00:00'));
        $manager->persist($document);

        $lines = [
            new ReceiptLine($document->id(), 1, new \DateTimeImmutable('2025-03-12'), 'Paris', 'Versailles', 5.58, 6.70, null, '12/03/2025 Paris Versailles 5,58 6,70'),
            new ReceiptLine($document->id(), 2, new \DateTimeImmutable('2025-03-19'), 'Paris', 'Versailles', 5.58, 6.70, null, '19/03/2025 Paris Versailles 5,58 6,70'),
            new ReceiptLine($document->id(), 3, new \DateTimeImmutable('2025-03-26'), 'Paris', 'Saint-Quentin', 3.83, 4.60, null, '26/03/2025 Paris Saint-Quentin 3,83 4,60'),
        ];
        foreach ($lines as $line) {
            $manager->persist($line);
        }

        $manager->persist(new ReceiptMatch($lines[0]->id(), $tollId, 95, ReceiptMatchStatus::Confirmed, ['Même date', 'Même montant', 'Même trajet']));
        $manager->persist(new ReceiptMatch($lines[1]->id(), $suggestedTollId, 70, ReceiptMatchStatus::Suggested, ['Même montant', 'Même trajet']));
    }

    private function loadParkingTicket(ObjectManager $manager, ParkingExpense $parking): void
    {
        $filename = 'ticket-parking-exemple.pdf';
        $expenseId = $parking->id()->value();

        $this->storeCopy($expenseId, $filename);
        $parking->setReceipt($filename, 'application/pdf');
        $parking->setReceiptMetadata($this->sha256($filename), null, new \DateTimeImmutable());
        $manager->persist($parking);
    }

    private function sha256(string $filename): string
    {
        $hash = hash_file('sha256', self::FILES_DIR.'/'.$filename);
        if (false === $hash) {
            throw new \RuntimeException(sprintf('Unable to hash fixture file "%s"', $filename));
        }

        return $hash;
    }

    /** `store()` déplace le fichier source : on lui passe une copie temporaire, jamais le fichier versionné. */
    private function storeCopy(string $storageId, string $filename): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'receipt-fixture-');
        if (false === $tmp || !copy(self::FILES_DIR.'/'.$filename, $tmp)) {
            throw new \RuntimeException(sprintf('Unable to copy fixture file "%s"', $filename));
        }
        $this->storage->store($storageId, $tmp, 'pdf');
    }
}
