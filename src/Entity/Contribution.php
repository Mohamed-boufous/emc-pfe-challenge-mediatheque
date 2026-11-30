<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Contribution
{
    public const ROLES = ['Auteur' => 'author', 'Traducteur' => 'translator', 'Illustrateur' => 'illustrator'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'contributions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Edition $edition = null;

    #[ORM\Column(length: 140)]
    #[Assert\NotBlank, Assert\Length(max: 140)]
    public string $name = '';

    #[ORM\Column(length: 16)]
    #[Assert\Choice(['author', 'translator', 'illustrator'])]
    public string $role = 'author';

    public function __toString(): string
    {
        return $this->name;
    }
}
