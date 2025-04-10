<?php

namespace App\Entity;

use App\Repository\ModerationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ModerationRepository::class)]
class Moderation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $elementType = null;

    #[ORM\Column]
    private ?int $elementId = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $moderator = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getElementType(): ?string
    {
        return $this->elementType;
    }

    public function setElementType(string $elementType): static
    {
        $this->elementType = $elementType;

        return $this;
    }

    public function getElementId(): ?int
    {
        return $this->elementId;
    }

    public function setElementId(int $elementId): static
    {
        $this->elementId = $elementId;

        return $this;
    }

    public function getModerator(): ?User
    {
        return $this->moderator;
    }

    public function setModerator(?User $moderator): static
    {
        $this->moderator = $moderator;

        return $this;
    }
}
