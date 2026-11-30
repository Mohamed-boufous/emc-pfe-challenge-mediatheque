<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use App\Service\DemoData;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DemoDataTest extends DatabaseTestCase
{
    public function testDemoIsRealisticAndCanBeRepeatedWithoutOverwritingLocalChanges(): void
    {
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $loader = new DemoData($this->em, $hasher, new MockClock('2026-11-30 09:00:00', 'UTC'));
        $password = bin2hex(random_bytes(12));
        self::assertTrue($loader->load($password));
        self::assertSame(240, $this->em->getRepository(Work::class)->count());
        self::assertGreaterThan(240, $this->em->getRepository(Copy::class)->count());
        self::assertSame(2, $this->em->getRepository(Site::class)->count());
        self::assertSame(2, $this->em->getRepository(Loan::class)->count(['closedAt' => null]));
        self::assertGreaterThan(20, $this->em->getRepository(Loan::class)->count());
        $account = $this->em->getRepository(User::class)->findOneBy(['role' => User::ADMIN]);
        self::assertTrue($hasher->isPasswordValid($account, $password));

        $work = $this->em->getRepository(Work::class)->findOneBy(['title' => 'Atlas du littoral']);
        $work->title = 'Titre ajusté';
        $this->em->flush();
        self::assertFalse($loader->load($password));
        self::assertSame(1, $this->em->getRepository(Work::class)->count(['title' => 'Titre ajusté']));
    }
}
