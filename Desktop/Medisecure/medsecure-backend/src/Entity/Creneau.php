<?php

namespace App\Entity;

use App\Repository\CreneauRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CreneauRepository::class)]
class Creneau
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }
    #[ORM\Column(length: 100)]
#[Assert\NotBlank]
#[Assert\Length(max: 100)]
private ?string $medecin = null;

#[ORM\Column]
#[Assert\NotNull]
private ?\DateTimeImmutable $debut = null;

#[ORM\Column]
#[Assert\NotNull]
#[Assert\GreaterThan(propertyPath: 'debut', message: 'La fin doit être après le début.')]
private ?\DateTimeImmutable $fin = null;

public function getMedecin(): ?string { return $this->medecin; }
public function setMedecin(?string $medecin): static { $this->medecin = $medecin; return $this; }

public function getDebut(): ?\DateTimeImmutable { return $this->debut; }
public function setDebut(?\DateTimeImmutable $debut): static { $this->debut = $debut; return $this; }

public function getFin(): ?\DateTimeImmutable { return $this->fin; }
public function setFin(?\DateTimeImmutable $fin): static { $this->fin = $fin; return $this; }
}
