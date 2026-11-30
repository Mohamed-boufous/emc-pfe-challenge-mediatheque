<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(name: 'loan_member_active', columns: ['member_id', 'closed_at'])]
#[ORM\Index(name: 'loan_copy_active', columns: ['copy_id', 'closed_at'])]
#[ORM\Index(name: 'loan_borrowed_date', columns: ['borrowed_at'])]
class Loan
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $closedAt = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $renewedAt = null;

    #[ORM\Column(length: 12, nullable: true)]
    public ?string $outcome = null;

    #[ORM\Column]
    public int $penaltyCents = 0;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public User $member,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public Copy $copy,
        #[ORM\Column] public \DateTimeImmutable $borrowedAt,
        #[ORM\Column] public \DateTimeImmutable $dueAt,
        #[ORM\Column] public int $termDays,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
