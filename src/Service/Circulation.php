<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Entity\User;
use App\Entity\Work;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

final class Circulation
{
    public const LATE_DAY_CENTS = 200;
    public const HOLD_HOURS = 72;

    public function __construct(private EntityManagerInterface $em, private ClockInterface $clock)
    {
    }

    public function borrow(int $copyId, int $memberId): Loan
    {
        return $this->onWork($this->workId('copy', $copyId), function (Work $work, \DateTimeImmutable $now) use ($copyId, $memberId): Loan {
            // The member lock precedes the quota read, including for concurrent loans of different works.
            $member = $this->member($memberId);
            $copy = $this->em->find(Copy::class, $copyId);
            if ($copy->condition !== Copy::GOOD || $this->hasOpenLoan($copy)) {
                throw new RuleViolation('Cet exemplaire n’est pas disponible.');
            }
            $queue = $this->allocate($work, $now);
            foreach ($queue as $reservation) {
                if ($reservation->heldCopy === $copy) {
                    if ($reservation->member !== $member) {
                        throw new RuleViolation('Cet exemplaire est réservé à un autre adhérent.');
                    }
                    $reservation->resolve('collected', $now);
                } elseif ($reservation->member === $member) {
                    throw new RuleViolation('Utilisez l’exemplaire mis de côté pour cet adhérent.');
                }
            }
            if ($this->em->getRepository(Loan::class)->count(['member' => $member, 'closedAt' => null]) >= $member->plan->maxLoans) {
                throw new RuleViolation('Le quota de prêts simultanés est atteint.');
            }

            $term = $member->plan->loanDays;
            $loan = new Loan($member, $copy, $now, $now->modify("+$term days"), $term);
            $this->em->persist($loan);

            return $loan;
        });
    }

    public function closeLoan(int $loanId, string $condition): void
    {
        $this->assertCondition($condition);
        $this->onWork($this->workId('loan', $loanId), function (Work $work, \DateTimeImmutable $now) use ($loanId, $condition): void {
            $loan = $this->openLoan($loanId);
            $lateSeconds = max(0, $now->getTimestamp() - $loan->dueAt->getTimestamp());
            $loan->penaltyCents = self::LATE_DAY_CENTS * intdiv($lateSeconds + 86399, 86400);
            $loan->outcome = $condition === Copy::GOOD ? 'returned' : $condition;
            $loan->closedAt = $now;
            $loan->copy->condition = $condition;
            $this->em->flush();
            $this->allocate($work, $now);
        });
    }

    public function reserve(int $workId, int $memberId): Reservation
    {
        return $this->onWork($workId, function (Work $work, \DateTimeImmutable $now) use ($memberId): Reservation {
            $member = $this->member($memberId);
            foreach ($this->allocate($work, $now) as $existing) {
                if ($existing->member === $member) {
                    throw new RuleViolation('Vous avez déjà une réservation active pour cette œuvre.');
                }
            }

            $reservation = new Reservation($member, $work, $now);
            $this->em->persist($reservation);
            $this->em->flush();
            $this->allocate($work, $now);

            return $reservation;
        });
    }

    public function cancel(int $reservationId, ?int $memberId = null): void
    {
        $this->onWork($this->workId('reservation', $reservationId), function (Work $work, \DateTimeImmutable $now) use ($reservationId, $memberId): void {
            $reservation = $this->em->find(Reservation::class, $reservationId);
            if ($memberId !== null && $reservation->member->getId() !== $memberId) {
                throw new RuleViolation('Réservation introuvable.');
            }
            if ($reservation->resolvedAt !== null) {
                throw new RuleViolation('Cette réservation est déjà close.');
            }
            $reservation->resolve('cancelled', $now);
            $this->em->flush();
            $this->allocate($work, $now);
        });
    }

    public function renew(int $loanId, ?int $memberId = null): void
    {
        $this->onWork($this->workId('loan', $loanId), function (Work $work, \DateTimeImmutable $now) use ($loanId, $memberId): void {
            $loan = $this->openLoan($loanId, $memberId);
            if ($loan->renewedAt !== null || $loan->dueAt <= $now) {
                throw new RuleViolation('Seul un prêt non échu et jamais prolongé peut être prolongé.');
            }
            if ($this->allocate($work, $now) !== []) {
                throw new RuleViolation('Un adhérent attend cette œuvre.');
            }

            $loan->dueAt = $loan->dueAt->modify(sprintf('+%d days', $loan->termDays));
            $loan->renewedAt = $now;
        });
    }

    public function changeCondition(int $copyId, string $condition): void
    {
        $this->assertCondition($condition);
        $this->onWork($this->workId('copy', $copyId), function (Work $work, \DateTimeImmutable $now) use ($copyId, $condition): void {
            $copy = $this->em->find(Copy::class, $copyId);
            if ($this->hasOpenLoan($copy)) {
                throw new RuleViolation('Clôturez le prêt pour signaler la perte ou la dégradation.');
            }
            if ($condition !== Copy::GOOD) {
                foreach ($this->queue($work) as $reservation) {
                    if ($reservation->heldCopy === $copy && $reservation->expiresAt > $now) {
                        $reservation->heldCopy = null;
                        $reservation->expiresAt = null;
                    }
                }
            }
            $copy->condition = $condition;
            $this->em->flush();
            $this->allocate($work, $now);
        });
    }

    public function transfer(int $copyId, int $siteId): void
    {
        $this->onWork($this->workId('copy', $copyId), function (Work $work, \DateTimeImmutable $now) use ($copyId, $siteId): void {
            $copy = $this->em->find(Copy::class, $copyId);
            $site = $this->em->find(Site::class, $siteId);
            if ($site === null || $site === $copy->site || $copy->condition !== Copy::GOOD || $this->hasOpenLoan($copy)) {
                throw new RuleViolation('Le transfert exige un exemplaire disponible et un autre site.');
            }
            foreach ($this->allocate($work, $now) as $reservation) {
                if ($reservation->heldCopy === $copy) {
                    throw new RuleViolation('Cet exemplaire a été mis de côté ; il ne peut pas être transféré.');
                }
            }
            $this->em->persist(new Transfer($copy, $copy->site, $site, $now));
            $copy->site = $site;
        });
    }

    public function refreshReservations(int $workId): void
    {
        $this->onWork($workId, $this->allocate(...));
    }

    private function onWork(int $workId, callable $operation): mixed
    {
        return $this->em->wrapInTransaction(function () use ($workId, $operation): mixed {
            // A single ordered row lock serializes every circulation mutation of this work.
            $work = $this->em->find(Work::class, $workId, LockMode::PESSIMISTIC_WRITE);
            if ($work === null) {
                throw new RuleViolation('Œuvre introuvable.');
            }

            return $operation($work, $this->clock->now()->setTimezone(new \DateTimeZone('UTC')));
        });
    }

    private function member(int $id): User
    {
        $member = $this->em->find(User::class, $id, LockMode::PESSIMISTIC_WRITE);
        if ($member === null || $member->role !== User::MEMBER || $member->plan === null) {
            throw new RuleViolation('Adhérent ou formule introuvable.');
        }

        return $member;
    }

    private function workId(string $type, int $id): int
    {
        $sql = match ($type) {
            'copy' => 'SELECT e.work_id FROM copy c JOIN edition e ON e.id = c.edition_id WHERE c.id = ?',
            'loan' => 'SELECT e.work_id FROM loan l JOIN copy c ON c.id = l.copy_id JOIN edition e ON e.id = c.edition_id WHERE l.id = ?',
            'reservation' => 'SELECT work_id FROM reservation WHERE id = ?',
        };
        $workId = $this->em->getConnection()->fetchOne($sql, [$id]);
        if ($workId === false) {
            throw new RuleViolation('Élément introuvable.');
        }

        return (int) $workId;
    }

    private function openLoan(int $id, ?int $memberId = null): Loan
    {
        $loan = $this->em->find(Loan::class, $id);
        if ($loan === null || ($memberId !== null && $loan->member->getId() !== $memberId)) {
            throw new RuleViolation('Prêt introuvable.');
        }
        if ($loan->closedAt !== null) {
            throw new RuleViolation('Ce prêt est déjà clos.');
        }

        return $loan;
    }

    private function hasOpenLoan(Copy $copy): bool
    {
        return $this->em->getRepository(Loan::class)->count(['copy' => $copy, 'closedAt' => null]) > 0;
    }

    private function assertCondition(string $condition): void
    {
        if (!in_array($condition, [Copy::GOOD, Copy::LOST, Copy::DAMAGED], true)) {
            throw new RuleViolation('État physique invalide.');
        }
    }

    /** @return list<Reservation> */
    private function queue(Work $work): array
    {
        return $this->em->getRepository(Reservation::class)->findBy(['work' => $work, 'resolvedAt' => null], ['id' => 'ASC']);
    }

    /** @return list<Reservation> Active holds and unresolved requests, in FIFO order. */
    private function allocate(Work $work, \DateTimeImmutable $now): array
    {
        $active = [];
        $heldIds = [];
        $waiting = [];
        foreach ($this->queue($work) as $reservation) {
            if ($reservation->expiresAt !== null && $reservation->expiresAt <= $now) {
                $reservation->resolve('expired', $now);
                continue;
            }
            $active[] = $reservation;
            if ($reservation->heldCopy === null) {
                $waiting[] = $reservation;
            } else {
                $heldIds[$reservation->heldCopy->getId()] = true;
            }
        }
        if ($waiting === []) {
            return $active;
        }

        $copies = $this->em->createQueryBuilder()->select('c')->from(Copy::class, 'c')
            ->join('c.edition', 'e')->leftJoin(Loan::class, 'l', 'WITH', 'l.copy = c AND l.closedAt IS NULL')
            ->where('e.work = :work AND c.condition = :condition AND l.id IS NULL')
            ->setParameter('work', $work)->setParameter('condition', Copy::GOOD)->orderBy('c.id', 'ASC')
            ->getQuery()->getResult();

        $index = 0;
        foreach ($copies as $copy) {
            if (isset($heldIds[$copy->getId()])) {
                continue;
            }
            $waiting[$index]->heldCopy = $copy;
            $waiting[$index]->expiresAt = $now->modify(sprintf('+%d hours', self::HOLD_HOURS));
            if (++$index === count($waiting)) {
                break;
            }
        }

        return $active;
    }
}
