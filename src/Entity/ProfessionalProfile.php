<?php

namespace App\Entity;

use App\Repository\ProfessionalProfileRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProfessionalProfileRepository::class)]
class ProfessionalProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $userProfile = null;

    /*
     * @Assert\NotBlank(message="Bio is required.")
     * @Assert\Length(max=500, maxMessage="Bio should not be longer than 500 characters.")
     */
    #[ORM\Column(type: Types::TEXT, nullable: false)]
    private ?string $bio = null;

    /**
     * @Assert\NotBlank(message="Professional Type is required.")
     */
    #[ORM\Column(length: 50, nullable: false)]
    private ?string $professionalType = null;

    /**
     * @Assert\NotBlank(message="Activity Location is required.")
     */
    #[ORM\Column(length: 255, nullable: false)]
    private ?string $activityLocation = null;

    /**
     * @Assert\NotBlank(message="Covered Area is required.")
     */
    #[ORM\Column(type: Types::TEXT, nullable: false)]
    private ?string $coveredArea = null;

    /**
     * @Assert\Url(message="Please provide a valid portfolio URL.")
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $portfolioUrl = null;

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
}
