<?php

namespace App\Entity;

use App\Repository\ServiceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity(repositoryClass: ServiceRepository::class)]
class Service
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message:"Title should not be empty.")]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 1000, maxMessage: 'Description cannot exceed 100 characters.')]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Service type cannot exceed 100 characters')]
    private ?string $serviceType = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Positive(message: 'Price must be a positive number.')]
    private ?float $price = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Duration must be a positive integer.')]
    private ?int $duration = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $availability = [];

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\length(max: 255, maxMessage: 'Location cannot exceed 255 characters')]
    private ?string $location = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $isApproved = null;

    #[ORM\ManyToOne(inversedBy: 'services')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ProfessionalProfile $professionalProfile = null;

    // pour masquer un service pour tous les acteurs (sauf admin)
    #[ORM\Column(options: ["default" => true])]
    private ?bool $isVisible = true;

    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'service')]
    private Collection $bookings;

    #[ORM\OneToMany(targetEntity: ServiceImage::class, mappedBy: 'service', cascade: ['persist', 'remove'])]
    private Collection $serviceImages;

    public function __construct()
    {
        $this->bookings = new ArrayCollection();
        $this->isApproved=null; // Pending by default
        $this->serviceImages = new ArrayCollection(); // Initialize the collection
    }
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getServiceType(): ?string
    {
        return $this->serviceType;
    }

    public function setServiceType(?string $serviceType): static
    {
        $this->serviceType = $serviceType;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(?float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getAvailability(): ?array
    {
        return $this->availability;
    }

    public function setAvailability(array $availability): static
    {
        $this->availability = $availability;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function isApproved(): ?bool
    {
        return $this->isApproved;
    }

    public function setIsApproved(?bool $isApproved): self
    {
        $this->isApproved = $isApproved;

        return $this;
    }

    public function getProfessionalProfile(): ?ProfessionalProfile
    {
        return $this->professionalProfile;
    }

    public function setProfessionalProfile(?ProfessionalProfile $professionalProfile): static
    {
        $this->professionalProfile = $professionalProfile;

        return $this;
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

    public function getBookings(): Collection
    {
        return $this->bookings;
    }

    public function getApprovedReviews(): array
    {
        $reviews = [];
        foreach ($this->getBookings() as $booking) {
            $review = $booking->getReview();
            if ($review && $review->isApproved()) {
                $reviews[] = $review;
            }
        }
        return $reviews;
    }

    public function getAverageRating(): ?float
    {
        $reviews = $this->getApprovedReviews();
        if (count($reviews) === 0) {
            return 0.0;
        }
        $sum = array_reduce($reviews, fn($carry, $r) => $carry + $r->getRating(), 0);
        return round($sum / count($reviews), 1);
    }

    public function getReviewCount(): int
    {
        return count($this->getApprovedReviews());
    }


    // Get professional profile fullName direcly from service
    public function getProfessionalFullName(): ?string
    {
        return $this->professionalProfile?->getUserProfile()->getFullName();
    }

    public function getReviewStats(): array
    {
        $approvedReviews = $this->getApprovedReviews();
        $total = count($approvedReviews);
        $avg = $total > 0 ? array_sum(array_map(fn($r) => $r->getRating(), $approvedReviews)) / $total : null;

        return [
            'averageRating' => $avg,
            'reviewCount' => $total,
        ];
    }

    /**
     * @return Collection<int, ServiceImage>
     */
    public function getServiceImages(): Collection
    {
        return $this->serviceImages;
    }

    /**
     * @param ServiceImage $serviceImage
     * @return $this
     */
    public function addServiceImage(ServiceImage $serviceImage): static
    {
        if (!$this->serviceImages->contains($serviceImage)) {
            $this->serviceImages->add($serviceImage);
            $serviceImage->setService($this); // Ensure the inverse side is set
        }
        return $this;
    }

    /**
     * @param ServiceImage $serviceImage
     * @return $this
     */
    public function removeServiceImage(ServiceImage $serviceImage): static
    {
        if ($this->serviceImages->removeElement($serviceImage)) {
            // Set the owning side to null (optional, depending on your logic)
            $serviceImage->setService(null);
        }
        return $this;
    }

}
