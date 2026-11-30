<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Work
{
    public const KINDS = ['Livre' => 'book', 'Bande dessinée' => 'comic', 'DVD' => 'dvd'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank, Assert\Length(max: 180)]
    public string $title = '';

    #[ORM\Column(length: 12)]
    #[Assert\Choice(['book', 'comic', 'dvd'])]
    public string $kind = 'book';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 5000)]
    public ?string $summary = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->title;
    }
}
