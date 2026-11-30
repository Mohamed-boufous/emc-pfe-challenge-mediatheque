<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Transfer
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public Copy $copy,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public Site $fromSite,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public Site $toSite,
        #[ORM\Column] public \DateTimeImmutable $movedAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
