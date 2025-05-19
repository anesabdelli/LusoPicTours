<?php

namespace App\Entity;

use App\Repository\ProfessionalProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity(repositoryClass: ProfessionalProfileRepository::class)]
class ProfessionalProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $userProfile = null;

    #[Assert\NotBlank(message: "Bio is required.")]
    #[ORM\Column(type: Types::TEXT, nullable: false)]
    private ?string $bio = null;

    #[Assert\NotBlank(message: "Professional Type is required.")]
    #[ORM\Column(length: 50, nullable: false)]
    private ?string $professionalType = null;

    #[Assert\NotBlank(message: "Activity Location is required.")]
    #[ORM\Column(length: 255, nullable: false)]
    private ?string $activityLocation = null;

    #[Assert\NotBlank(message: "Covered Area is required.")]
    #[ORM\Column(type: Types::TEXT, nullable: false)]
    private ?string $coveredArea = null;

    #[Assert\Url(message: "Please provide a valid portfolio URL.")]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $portfolioUrl = null;

    /**
     * @var Collection<int, Service>
     */
    #[ORM\OneToMany(targetEntity: Service::class, mappedBy: 'professionalProfile')]
    private Collection $services;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $status = null; // null = pending, true = approved, false = refused

    // pour masquer un profil pro pour tous les acteurs (sauf admin)
    #[ORM\Column(options: ["default" => true])]
    private ?bool $isVisible = true;

    public function __construct()
    {
        $this->services = new ArrayCollection();
        $this->isVisible = true;
        $this->status = null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserProfile(): ?User
    {
        return $this->userProfile;
    }

    public function setUserProfile(User $userProfile): static
    {
        $this->userProfile = $userProfile;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getProfessionalType(): ?string
    {
        return $this->professionalType;
    }

    public function setProfessionalType(?string $professionalType): static
    {
        $this->professionalType = $professionalType;

        return $this;
    }

    public function getActivityLocation(): ?string
    {
        return $this->activityLocation;
    }

    public function setActivityLocation(?string $activityLocation): static
    {
        $this->activityLocation = $activityLocation;

        return $this;
    }

    public function getCoveredArea(): ?string
    {
        return $this->coveredArea;
    }

    public function setCoveredArea(?string $coveredArea): static
    {
        $this->coveredArea = $coveredArea;

        return $this;
    }

    public function getPortfolioUrl(): ?string
    {
        return $this->portfolioUrl;
    }

    public function setPortfolioUrl(?string $portfolioUrl): static
    {
        $this->portfolioUrl = $portfolioUrl;

        return $this;
    }

    /**
     * @return Collection<int, Service>
     */
    public function getServices(): Collection
    {
        return $this->services;
    }

    public function addService(Service $service): static
    {
        if (!$this->services->contains($service)) {
            $this->services->add($service);
            $service->setProfessionalProfile($this);
        }

        return $this;
    }

    public function removeService(Service $service): static
    {
        if ($this->services->removeElement($service)) {
            // set the owning side to null (unless already changed)
            if ($service->getProfessionalProfile() === $this) {
                $service->setProfessionalProfile(null);
            }
        }

        return $this;
    }

    public function getFullName(): string
    {
        if ($this->userProfile === null) {
            return '';
        }

        return trim($this->userProfile->getFirstName() . ' ' . $this->userProfile->getLastName());
    }

    public function getStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(?bool $status): self
    {
        $this->status = $status;
        return $this;
    }

    // Optional helper methods for readability
    public function isApproved(): bool
    {
        return $this->status === true;
    }

    public function isRefused(): bool
    {
        return $this->status === false;
    }

    public function isPending(): bool
    {
        return $this->status === null;
    }

    public function isVisible(): ?bool
    {
        return $this->isVisible;
    }

    public function setIsVisible(bool $isVisible): static
    {
        $this->isVisible = $isVisible;
        return $this;
    }

}
