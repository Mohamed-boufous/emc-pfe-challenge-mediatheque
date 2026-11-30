<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Transfer;
use App\Service\Circulation;
use App\Service\RuleViolation;
use Symfony\Component\Clock\MockClock;

final class CirculationTest extends DatabaseTestCase
{
    private MockClock $clock;
    private Circulation $circulation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new MockClock('2026-11-30 09:00:00', 'UTC');
        $this->circulation = new Circulation($this->em, $this->clock);
    }

    public function testLoanUsesPlanDurationAndLimitsSimultaneousLoansAcrossWorks(): void
    {
        $member = $this->member('Alice', 1, 21);
        $site = $this->site('A');
        $first = $this->copy('FIRST', $site);
        $second = $this->copy('SECOND', $site);
        $this->em->flush();

        $loan = $this->circulation->borrow($first->getId(), $member->getId());
        self::assertSame('2026-12-21 09:00:00', $loan->dueAt->format('Y-m-d H:i:s'));

        $this->expectExceptionMessage('Le quota');
        $this->circulation->borrow($second->getId(), $member->getId());
    }

    public function testCopyCannotBeLentTwice(): void
    {
        $first = $this->member('Alice');
        $second = $this->member('Basile');
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $this->circulation->borrow($copy->getId(), $first->getId());

        $this->expectException(RuleViolation::class);
        $this->circulation->borrow($copy->getId(), $second->getId());
    }

    public function testReturnServesFirstReservationAndExpiryLetsNextMemberBorrow(): void
    {
        $reader = $this->member('Alice');
        $first = $this->member('Basile');
        $second = $this->member('Celia');
        $copy = $this->copy('ONE', $this->site('B'));
        $work = $copy->edition->work;
        $this->em->flush();
        $loan = $this->circulation->borrow($copy->getId(), $reader->getId());
        $firstHold = $this->circulation->reserve($work->getId(), $first->getId());
        $nextHold = $this->circulation->reserve($work->getId(), $second->getId());
        self::assertNull($firstHold->heldCopy);

        $this->circulation->closeLoan($loan->getId(), Copy::GOOD);
        self::assertSame($copy, $firstHold->heldCopy);
        self::assertSame('B', $firstHold->heldCopy->site->code);
        self::assertSame('2026-12-03 09:00:00', $firstHold->expiresAt->format('Y-m-d H:i:s'));
        self::assertNull($nextHold->heldCopy);

        $this->clock->modify('+72 hours');
        $reissued = $this->circulation->borrow($copy->getId(), $second->getId());
        self::assertSame($second, $reissued->member);
        self::assertSame('expired', $firstHold->outcome);
        self::assertSame('collected', $nextHold->outcome);
    }

    public function testHoldCannotBeBorrowedByAnotherMemberAndLoanIsNotWritten(): void
    {
        $holder = $this->member('Alice');
        $other = $this->member('Basile');
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $this->circulation->reserve($copy->edition->work->getId(), $holder->getId());

        try {
            $this->circulation->borrow($copy->getId(), $other->getId());
            self::fail('Un emprunt ne peut pas prendre la place d’une mise de côté.');
        } catch (RuleViolation $exception) {
            self::assertStringContainsString('réservé', $exception->getMessage());
        }
        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM loan'));
    }

    public function testRenewalUsesInitialDurationButIsLimitedToOne(): void
    {
        $member = $this->member('Alice', 3, 7);
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $loan = $this->circulation->borrow($copy->getId(), $member->getId());

        $this->circulation->renew($loan->getId(), $member->getId());
        self::assertSame('2026-12-14', $loan->dueAt->format('Y-m-d'));
        $this->expectException(RuleViolation::class);
        $this->circulation->renew($loan->getId(), $member->getId());
    }

    public function testRenewalIsRejectedWhenAnotherMemberIsWaiting(): void
    {
        $member = $this->member('Alice');
        $copy = $this->copy('ONE', $this->site('A'));
        $another = $this->member('Basile');
        $this->em->flush();
        $loan = $this->circulation->borrow($copy->getId(), $member->getId());
        $this->circulation->reserve($copy->edition->work->getId(), $another->getId());

        $this->expectExceptionMessage('Un adhérent attend');
        $this->circulation->renew($loan->getId(), $member->getId());
    }

    public function testDamagedReturnChargesStartedLateDaysAndRestorationServesQueue(): void
    {
        $member = $this->member('Alice', 3, 7);
        $another = $this->member('Basile');
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $loan = $this->circulation->borrow($copy->getId(), $member->getId());
        $reservation = $this->circulation->reserve($copy->edition->work->getId(), $another->getId());
        $this->clock->modify('+8 days +1 second');

        $this->circulation->closeLoan($loan->getId(), Copy::DAMAGED);
        self::assertSame(400, $loan->penaltyCents);
        self::assertSame(Copy::DAMAGED, $copy->condition);
        self::assertNull($reservation->heldCopy);

        $this->circulation->changeCondition($copy->getId(), Copy::GOOD);
        self::assertSame($copy, $reservation->heldCopy);
    }

    public function testLossAtDeadlineClosesLoanWithoutPenalty(): void
    {
        $member = $this->member('Alice', 3, 7);
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $loan = $this->circulation->borrow($copy->getId(), $member->getId());
        $this->clock->modify('+7 days');

        $this->circulation->closeLoan($loan->getId(), Copy::LOST);
        self::assertSame(Copy::LOST, $copy->condition);
        self::assertNotNull($loan->closedAt);
        self::assertSame(0, $loan->penaltyCents);
    }

    public function testCancellingHoldReleasesItForNextReservation(): void
    {
        $member = $this->member('Alice');
        $another = $this->member('Basile');
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $first = $this->circulation->reserve($copy->edition->work->getId(), $member->getId());
        $next = $this->circulation->reserve($copy->edition->work->getId(), $another->getId());

        $this->circulation->cancel($first->getId(), $member->getId());
        self::assertSame('cancelled', $first->outcome);
        self::assertSame($copy, $next->heldCopy);
    }

    public function testTransferUpdatesSiteAndKeepsAuditRecord(): void
    {
        $origin = $this->site('A');
        $destination = $this->site('B');
        $copy = $this->copy('ONE', $origin);
        $this->em->flush();

        $this->circulation->transfer($copy->getId(), $destination->getId());
        $record = $this->em->getRepository(Transfer::class)->findOneBy(['copy' => $copy]);
        self::assertSame($origin, $record->fromSite);
        self::assertSame($destination, $record->toSite);
        self::assertSame($destination, $copy->site);
    }

    public function testLoanedCopyCannotBeTransferred(): void
    {
        $member = $this->member('Alice');
        $copy = $this->copy('ONE', $this->site('A'));
        $destination = $this->site('B');
        $this->em->flush();
        $this->circulation->borrow($copy->getId(), $member->getId());

        $this->expectException(RuleViolation::class);
        $this->circulation->transfer($copy->getId(), $destination->getId());
    }

    public function testMemberCannotRenewAnotherMembersLoan(): void
    {
        $member = $this->member('Alice');
        $another = $this->member('Basile');
        $copy = $this->copy('ONE', $this->site('A'));
        $this->em->flush();
        $loan = $this->circulation->borrow($copy->getId(), $member->getId());

        $this->expectException(RuleViolation::class);
        $this->circulation->renew($loan->getId(), $another->getId());
    }
}
