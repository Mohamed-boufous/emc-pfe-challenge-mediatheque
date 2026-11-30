<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[UniqueEntity('isbn')]
class Edition
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    public ?Work $work = null;

    #[ORM\Column(length: 13, unique: true, nullable: true)]
    #[Assert\Isbn(type: 'isbn13', message: 'Saisissez un ISBN-13 valide sans séparateur.')]
    #[Assert\Regex('/^[0-9]{13}$/D')]
    public ?string $isbn = null;

    #[ORM\Column(length: 140, nullable: true)]
    #[Assert\Length(max: 140)]
    public ?string $publisher = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $coverUrl = null;

    /** @var Collection<int, Contribution> */
    #[ORM\OneToMany(mappedBy: 'edition', targetEntity: Contribution::class, cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $contributions;

    public function __construct()
    {
        $this->contributions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        $details = $this->isbn ?? $this->publisher ?? ('édition '.$this->id);

        return $this->work.' — '.$details;
    }

    /** @return Collection<int, Contribution> */
    public function getContributions(): Collection
    {
        return $this->contributions;
    }

    public function addContribution(Contribution $contribution): void
    {
        if (!$this->contributions->contains($contribution)) {
            $this->contributions->add($contribution);
            $contribution->edition = $this;
        }
    }

    public function removeContribution(Contribution $contribution): void
    {
        $this->contributions->removeElement($contribution);
    }
}
