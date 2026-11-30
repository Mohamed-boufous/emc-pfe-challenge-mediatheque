<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(name: 'reservation_queue', columns: ['work_id', 'resolved_at', 'id'])]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    public ?Copy $heldCopy = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\Column(length: 12, nullable: true)]
    public ?string $outcome = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public User $member,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public Work $work,
        #[ORM\Column] public \DateTimeImmutable $requestedAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function resolve(string $outcome, \DateTimeImmutable $time): void
    {
        $this->outcome = $outcome;
        $this->resolvedAt = $time;
    }
}
