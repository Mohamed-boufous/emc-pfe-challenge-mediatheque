<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\MembershipPlan;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StaffTest extends WebTestCase
{
    public function testStaffCanCheckOutAndReturnThroughTheNormalForms(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get('doctrine')->getManager();
        DatabaseTestCase::clearTestDatabase($em);
        $site = new Site();
        $site->code = 'DEMO';
        $site->name = 'Site de test';
        $site->address = 'Adresse fictive';
        $work = new Work();
        $work->title = 'Un atlas de quartier';
        $edition = new Edition();
        $edition->work = $work;
        $copy = new Copy();
        $copy->barcode = 'TEST-01';
        $copy->edition = $edition;
        $copy->site = $site;
        $plan = new MembershipPlan();
        $plan->name = 'Adhésion de test';
        $member = new User();
        $member->email = 'lecteur@example.test';
        $member->name = 'Adhérent';
        $member->plan = $plan;
        $librarian = new User();
        $librarian->email = 'agent@example.test';
        $librarian->name = 'Personnel';
        $librarian->role = User::LIBRARIAN;
        foreach ([$site, $work, $edition, $copy, $plan, $member, $librarian] as $entity) {
            $em->persist($entity);
        }
        $em->flush();
        $client->loginUser($librarian);

        $client->request('POST', '/gestion/actions/borrow', ['barcode' => $copy->barcode, 'email' => $member->email]);
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/gestion');
        self::assertResponseIsSuccessful();
        $client->submitForm('Enregistrer le prêt', ['barcode' => $copy->barcode, 'email' => $member->email]);
        self::assertResponseRedirects('/gestion', 303);
        $client->followRedirect();
        self::assertSelectorTextContains('table', 'Un atlas de quartier');

        $client->submitForm('Clôturer', ['condition' => 'damaged']);
        self::assertResponseRedirects('/gestion', 303);
        $db = self::getContainer()->get('doctrine')->getConnection();
        self::assertSame('damaged', $db->fetchOne('SELECT physical_state FROM copy'));
        self::assertSame('damaged', $db->fetchOne('SELECT outcome FROM loan'));
    }

    public function testIsbnImportAcceptsAnEmptyWorkField(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get('doctrine')->getManager();
        DatabaseTestCase::clearTestDatabase($em);

        $librarian = new User();
        $librarian->email = 'agent@example.test';
        $librarian->name = 'Personnel';
        $librarian->role = User::LIBRARIAN;
        $work = new Work();
        $work->title = 'Atlas local';
        $edition = new Edition();
        $edition->work = $work;
        $edition->isbn = '9780140328721';
        foreach ([$librarian, $work, $edition] as $entity) {
            $em->persist($entity);
        }
        $em->flush();
        $client->loginUser($librarian);

        $client->request('GET', '/gestion/import-isbn');
        $client->submitForm('Importer', ['isbns' => "9780140328721\n000", 'work' => '']);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('tbody', 'Édition locale conservée');
        self::assertSelectorTextContains('tbody', 'ISBN invalide');
    }
}
