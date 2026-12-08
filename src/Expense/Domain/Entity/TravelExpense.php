<?php

declare(strict_types=1);

namespace App\Expense\Domain\Entity;

use App\Expense\Domain\Enum\ExpenseType;
use App\Expense\Domain\Enum\VehicleType;
use App\Expense\Domain\ValueObject\ExpenseCopyRates;
use App\Expense\Domain\ValueObject\ExpenseId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class TravelExpense extends Expense
{
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $departure;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $arrival;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $distanceKm;

    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    private ?int $vehiclePower;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $roundTrip;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: VehicleType::class, options: ['default' => 'car'])]
    private VehicleType $vehicleType;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isElectric;

    public function __construct(
        ExpenseId $id,
        string $personId,
        \DateTimeImmutable $date,
        ?string $description,
        ?string $departure,
        ?string $arrival,
        float $distanceKm,
        ?int $vehiclePower,
        bool $roundTrip = false,
        VehicleType $vehicleType = VehicleType::Car,
        bool $isElectric = false,
    ) {
        if ($distanceKm <= 0.0) {
            throw new \InvalidArgumentException('Distance must be greater than zero.');
        }

        parent::__construct($id, $personId, $date, $description);
        $this->departure = $departure;
        $this->arrival = $arrival;
        $this->distanceKm = (string) $distanceKm;
        $this->vehiclePower = $vehiclePower;
        $this->roundTrip = $roundTrip;
        $this->vehicleType = $vehicleType;
        $this->isElectric = $isElectric;
    }

    public function setDeparture(?string $departure): void
    {
        $this->departure = $departure;
        $this->touch();
    }

    public function setArrival(?string $arrival): void
    {
        $this->arrival = $arrival;
        $this->touch();
    }

    public function setDistanceKm(float $km): void
    {
        if ($km <= 0.0) {
            throw new \InvalidArgumentException('Distance must be greater than zero.');
        }

        $this->distanceKm = (string) $km;
        $this->touch();
    }

    public function setVehiclePower(?int $power): void
    {
        $this->vehiclePower = $power;
        $this->touch();
    }

    public function setRoundTrip(bool $rt): void
    {
        $this->roundTrip = $rt;
        $this->touch();
    }

    public function setVehicleType(VehicleType $vt): void
    {
        $this->vehicleType = $vt;
        $this->touch();
    }

    public function setIsElectric(bool $e): void
    {
        $this->isElectric = $e;
        $this->touch();
    }

    public function type(): ExpenseType
    {
        return ExpenseType::Travel;
    }

    public function amount(): float
    {
        // Barème kilométrique dépend du cumul annuel — calculer via KilometricAllowanceCalculator.
        return 0.0;
    }

    public function departure(): ?string
    {
        return $this->departure;
    }

    public function arrival(): ?string
    {
        return $this->arrival;
    }

    public function distanceKm(): float
    {
        return (float) $this->distanceKm;
    }

    public function vehiclePower(): ?int
    {
        return $this->vehiclePower;
    }

    public function roundTrip(): bool
    {
        return $this->roundTrip;
    }

    public function vehicleType(): VehicleType
    {
        return $this->vehicleType;
    }

    public function isElectric(): bool
    {
        return $this->isElectric;
    }

    public function effectiveDistanceKm(): float
    {
        return $this->roundTrip ? $this->distanceKm() * 2.0 : $this->distanceKm();
    }

    public function copyTo(ExpenseId $id, \DateTimeImmutable $date, string $seriesId, ExpenseCopyRates $rates): static
    {
        $copy = new static(
            $id,
            $this->personId,
            $date,
            $this->description,
            $this->departure,
            $this->arrival,
            $this->distanceKm(),
            $this->vehiclePower,
            $this->roundTrip,
            $this->vehicleType,
            $this->isElectric,
        );
        $copy->seriesId = $seriesId;

        return $copy;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_merge($this->baseArray(), [
            'departure' => $this->departure,
            'arrival' => $this->arrival,
            'distanceKm' => $this->distanceKm(),
            'vehiclePower' => $this->vehiclePower,
            'roundTrip' => $this->roundTrip,
            'vehicleType' => $this->vehicleType->value,
            'isElectric' => $this->isElectric,
        ]);
    }
}
