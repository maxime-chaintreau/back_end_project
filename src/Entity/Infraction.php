<?php

namespace App\Entity;

use App\Repository\InfractionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: InfractionRepository::class)]
class Infraction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom de la course est obligatoire')]
    private ?string $raceName = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description est obligatoire')]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: "La date de l'infraction est obligatoire")]
    private ?\DateTime $occurredAt = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1, max: 12, notInRangeMessage: 'Penalty points must be between {{ min }} and {{ max }}')]
    private ?int $penaltyPoints = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: 'The fine must be greater than 0')]
    private ?float $fineAmount = null;

    #[ORM\ManyToOne(inversedBy: 'infractions')]
    private ?Driver $driver = null;

    #[ORM\ManyToOne(inversedBy: 'infractions')]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRaceName(): ?string
    {
        return $this->raceName;
    }

    public function setRaceName(string $raceName): static
    {
        $this->raceName = $raceName;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getOccurredAt(): ?\DateTime
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(\DateTime $occurredAt): static
    {
        $this->occurredAt = $occurredAt;

        return $this;
    }

    public function getPenaltyPoints(): ?int
    {
        return $this->penaltyPoints;
    }

    public function setPenaltyPoints(?int $penaltyPoints): static
    {
        $this->penaltyPoints = $penaltyPoints;

        return $this;
    }

    public function getFineAmount(): ?float
    {
        return $this->fineAmount;
    }

    public function setFineAmount(?float $fineAmount): static
    {
        $this->fineAmount = $fineAmount;

        return $this;
    }

    public function getDriver(): ?Driver
    {
        return $this->driver;
    }

    public function setDriver(?Driver $driver): static
    {
        $this->driver = $driver;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }

    #[Assert\Callback]
    public function validateTargetAndSanction(ExecutionContextInterface $context): void
    {
        if (($this->driver === null) === ($this->team === null)) {
            $context->buildViolation('An infraction targets either a driver or a team (exactly one).')
                ->atPath('driver')
                ->addViolation();
        }

        if ($this->penaltyPoints === null && $this->fineAmount === null) {
            $context->buildViolation('An infraction needs penalty points and/or a fine.')
                ->atPath('penaltyPoints')
                ->addViolation();
        }
    }
}
