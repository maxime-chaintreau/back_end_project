<?php

namespace App\Entity;

use App\Repository\DriverRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: DriverRepository::class)]
class Driver
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    #[Assert\Length(min: 3, max: 50,
        minMessage: 'The first name must be at least {{ limit }} characters long',
        maxMessage: 'The first name cannot be longer than {{ limit }} characters')]
    private ?string $firstName = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(min: 3, max: 150,
        minMessage: 'The last name must be at least {{ limit }} characters long',
        maxMessage: 'The last name cannot be longer than {{ limit }} characters')]
    private ?string $lastName = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Les points de licence sont obligatoires')]
    #[Assert\Range(min: 0, max: 12, notInRangeMessage: 'License points must be between {{ min }} and {{ max }}')]
    private ?int $licensePoints = 12;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'La date de début en F1 est obligatoire')]
    private ?\DateTime $startedAt = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Le statut titulaire/réserviste est obligatoire')]
    private ?bool $starter = false;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['active', 'suspended'], message: 'Status must be active or suspended')]
    private ?string $status = 'active';

    #[ORM\ManyToOne(inversedBy: 'drivers')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Un pilote ne peut pas être sans écurie")]
    private ?Team $team = null;

    /**
     * @var Collection<int, Infraction>
     */
    #[ORM\OneToMany(targetEntity: Infraction::class, mappedBy: 'driver')]
    private Collection $infractions;

    public function __construct()
    {
        $this->infractions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getLicensePoints(): ?int
    {
        return $this->licensePoints;
    }

    public function setLicensePoints(int $licensePoints): static
    {
        $this->licensePoints = $licensePoints;

        return $this;
    }

    public function getStartedAt(): ?\DateTime
    {
        return $this->startedAt;
    }

    public function setStartedAt(\DateTime $startedAt): static
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function isStarter(): ?bool
    {
        return $this->starter;
    }

    public function setStarter(bool $starter): static
    {
        $this->starter = $starter;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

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

    /**
     * @return Collection<int, Infraction>
     */
    public function getInfractions(): Collection
    {
        return $this->infractions;
    }

    public function addInfraction(Infraction $infraction): static
    {
        if (!$this->infractions->contains($infraction)) {
            $this->infractions->add($infraction);
            $infraction->setDriver($this);
        }

        return $this;
    }

    public function removeInfraction(Infraction $infraction): static
    {
        if ($this->infractions->removeElement($infraction)) {
            // set the owning side to null (unless already changed)
            if ($infraction->getDriver() === $this) {
                $infraction->setDriver(null);
            }
        }

        return $this;
    }
}
