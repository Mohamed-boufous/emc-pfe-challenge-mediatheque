<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Service\Reports;
use Symfony\Component\Clock\MockClock;

final class ReportsTest extends DatabaseTestCase
{
    public function testRotationRankingAndNeverBorrowedUseTheSameLoanHistory(): void
    {
        $clock = new MockClock('2026-11-30 09:00:00', 'UTC');
        $member = $this->member('Alice');
        $site = $this->site('A');
        $popular = $this->copy('POPULAR', $site);
        $old = $this->copy('OLD', $site);
        $never = $this->copy('NEVER', $site);
        $never->condition = Copy::DAMAGED;

        foreach ([[$popular, '-5 days'], [$popular, '-10 days'], [$old, '-70 days']] as [$copy, $when]) {
            $date = $clock->now()->modify($when);
            $loan = new Loan($member, $copy, $date, $date->modify('+14 days'), 14);
            $loan->closedAt = $date->modify('+1 day');
            $loan->outcome = 'returned';
            $this->em->persist($loan);
        }
        $this->em->flush();

        $result = (new Reports($this->em->getConnection(), $clock))->circulation(30);
        self::assertSame(2, $result['loans']);
        self::assertSame(2, $result['copies']);
        self::assertEquals(1.0, $result['rotation']);
        self::assertSame(['Document POPULAR'], array_column($result['top'], 'title'));
        self::assertSame(1, $result['neverTotal']);
        self::assertSame(['Document NEVER'], array_column($result['never'], 'title'));
    }
}
