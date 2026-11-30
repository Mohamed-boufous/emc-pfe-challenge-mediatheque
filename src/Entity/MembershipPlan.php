<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[UniqueEntity('name')]
class MembershipPlan
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    #[Assert\NotBlank, Assert\Length(max: 80)]
    public string $name = '';

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 30)]
    public int $maxLoans = 3;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 90)]
    public int $loanDays = 14;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
