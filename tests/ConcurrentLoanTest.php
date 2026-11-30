<?php

declare(strict_types=1);

namespace App\Tests;

use App\Service\Circulation;
use App\Service\RuleViolation;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Doctrine\ORM\EntityManager;
use Symfony\Component\Clock\MockClock;

final class ConcurrentLoanTest extends DatabaseTestCase
{
    public function testConcurrentCheckoutCannotPassWorkOrMemberLockBeforeCommit(): void
    {
        $reader = $this->member('Alice', 1);
        $other = $this->member('Basile');
        $site = $this->site('A');
        $copy = $this->copy('FIRST', $site);
        $anotherCopy = $this->copy('SECOND', $site);
        $this->em->flush();

        $clock = new MockClock('2026-11-30 09:00:00', 'UTC');
        $db = $this->em->getConnection();
        $otherDb = DriverManager::getConnection($db->getParams());
        $otherDb->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
        $config = $this->em->getConfiguration();

        $db->beginTransaction();
        try {
            (new Circulation($this->em, $clock))->borrow($copy->getId(), $reader->getId());
            foreach ([[$copy->getId(), $other->getId()], [$anotherCopy->getId(), $reader->getId()]] as [$copyId, $memberId]) {
                $rival = new Circulation(new EntityManager($otherDb, $config), $clock);
                try {
                    $rival->borrow($copyId, $memberId);
                    self::fail('Une seconde transaction est passée avant la validation du premier prêt.');
                } catch (LockWaitTimeoutException) {
                    self::assertSame(0, (int) $otherDb->fetchOne('SELECT COUNT(*) FROM loan'));
                }
            }
            $db->commit();

            $rival = new Circulation(new EntityManager($otherDb, $config), $clock);
            try {
                $rival->borrow($anotherCopy->getId(), $reader->getId());
                self::fail('Le quota sur deux œuvres distinctes a été dépassé.');
            } catch (RuleViolation $violation) {
                self::assertStringContainsString('Le quota', $violation->getMessage());
            }
            self::assertSame(1, (int) $otherDb->fetchOne('SELECT COUNT(*) FROM loan WHERE closed_at IS NULL'));
        } finally {
            if ($db->isTransactionActive()) {
                $db->rollBack();
            }
            $otherDb->close();
        }
    }
}
