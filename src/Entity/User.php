<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $profilePictureUrl = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['admin', 'client', 'moderator', 'professional'])]
    private ?string $role = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $professionalType = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $language = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $registrationDate = null;

    /**
     * @var Collection<int, Booking>
     */
//    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'client')]
//    private Collection $bookings;

    public function __construct()
    {
        // Set registrationDate to current date and time if not provided
        $this->registrationDate =
            new \DateTime();
//        $this->bookings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getProfilePictureUrl(): ?string
    {
        return $this->profilePictureUrl;
    }

    public function setProfilePictureUrl(?string $profilePictureUrl): static
    {
        $this->profilePictureUrl = $profilePictureUrl;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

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

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getRegistrationDate(): ?\DateTimeInterface
    {
        return $this->registrationDate;
    }

    public function setRegistrationDate(\DateTimeInterface $registrationDate): self
    {
        $this->registrationDate = $registrationDate;

        return $this;
    }

    // TODO : later use/delete !
    /**
     * @return Collection<int, Booking>
     */
//    public function getBookings(): Collection
//    {
//        return $this->bookings;
//    }
//
//    public function addBooking(Booking $booking): static
//    {
//        if (!$this->bookings->contains($booking)) {
//            $this->bookings->add($booking);
//            $booking->setClient($this);
//        }
//
//        return $this;
//    }
//
//    public function removeBooking(Booking $booking): static
//    {
//        if ($this->bookings->removeElement($booking)) {
//            // set the owning side to null (unless already changed)
//            if ($booking->getClient() === $this) {
//                $booking->setClient(null);
//            }
//        }
//
//        return $this;
//    }
}
