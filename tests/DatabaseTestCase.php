<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\MembershipPlan;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class DatabaseTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get('doctrine')->getManager();
        self::clearTestDatabase($this->em);
    }

    public static function clearTestDatabase(EntityManagerInterface $em): void
    {
        $db = $em->getConnection();
        self::assertSame('mediatheques_test', $db->fetchOne('SELECT DATABASE()'));
        foreach (['transfer', 'reservation', 'loan', 'copy', 'contribution', 'edition', 'work', 'library_user', 'membership_plan', 'site'] as $table) {
            $db->executeStatement('DELETE FROM '.$table);
        }
        $em->clear();
    }

    protected function member(string $label, int $quota = 3, int $days = 14): User
    {
        $plan = new MembershipPlan();
        $plan->name = 'Formule '.$label;
        $plan->maxLoans = $quota;
        $plan->loanDays = $days;
        $member = new User();
        $member->email = strtolower($label).'@example.test';
        $member->name = $label;
        $member->plan = $plan;
        $this->em->persist($plan);
        $this->em->persist($member);

        return $member;
    }

    protected function site(string $code): Site
    {
        $site = new Site();
        $site->code = $code;
        $site->name = 'Médiathèque '.$code;
        $site->address = 'Adresse de démonstration';
        $this->em->persist($site);

        return $site;
    }

    protected function copy(string $barcode, Site $site, ?Work $work = null): Copy
    {
        if ($work === null) {
            $work = new Work();
            $work->title = 'Document '.$barcode;
            $this->em->persist($work);
        }
        $edition = new Edition();
        $edition->work = $work;
        $copy = new Copy();
        $copy->edition = $edition;
        $copy->site = $site;
        $copy->barcode = $barcode;
        $this->em->persist($edition);
        $this->em->persist($copy);

        return $copy;
    }
}
