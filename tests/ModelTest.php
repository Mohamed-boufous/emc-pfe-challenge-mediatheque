<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Contribution;
use App\Entity\Copy;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class ModelTest extends DatabaseTestCase
{
    public function testTwoSitesCanHoldSeparateEditionsOfTheSameWork(): void
    {
        $first = $this->copy('TEST-A', $this->site('A'));
        $second = $this->copy('TEST-B', $this->site('B'), $first->edition->work);
        foreach (['author', 'translator', 'illustrator'] as $role) {
            $contribution = new Contribution();
            $contribution->name = 'Contributeur '.$role;
            $contribution->role = $role;
            $second->edition->addContribution($contribution);
        }
        $this->em->flush();
        $this->em->clear();

        $copies = $this->em->getRepository(Copy::class)->findBy([], ['barcode' => 'ASC']);
        self::assertCount(2, $copies);
        self::assertSame($copies[0]->edition->work, $copies[1]->edition->work);
        self::assertNotSame($copies[0]->edition->getId(), $copies[1]->edition->getId());
        self::assertSame(['A', 'B'], array_map(static fn (Copy $copy) => $copy->site->code, $copies));
        self::assertCount(3, $copies[1]->edition->getContributions());
    }

    public function testDatabaseRejectsADuplicateInventoryCode(): void
    {
        $site = $this->site('A');
        $this->copy('DUPLICATE', $site);
        $this->em->flush();
        $this->copy('DUPLICATE', $site);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->flush();
    }
}
