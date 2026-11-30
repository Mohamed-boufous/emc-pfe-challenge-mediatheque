<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Contribution;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\MembershipPlan;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProductTest extends WebTestCase
{
    public function testPublicSearchAndAReservationAreVisibleToTheRightReader(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get('doctrine')->getManager();
        DatabaseTestCase::clearTestDatabase($em);
        $work = new Work();
        $work->title = 'L’Atlas des quartiers';
        $work->summary = 'Cartes et itinéraires des quartiers historiques.';
        $edition = new Edition();
        $edition->work = $work;
        $edition->isbn = '9780140328721';
        $edition->publisher = 'Édition du Levant';
        $author = new Contribution();
        $author->name = 'Autrice Demo';
        $edition->addContribution($author);
        $site = new Site();
        $site->code = 'JARDIN';
        $site->name = 'Médiathèque du Jardin';
        $site->address = 'Adresse fictive';
        $copy = new Copy();
        $copy->barcode = 'ATLAS-01';
        $copy->site = $site;
        $copy->edition = $edition;
        $plan = new MembershipPlan();
        $plan->name = 'Découverte';
        $reader = $this->reader('premier', $plan);
        $other = $this->reader('second', $plan);
        foreach ([$work, $edition, $site, $copy, $plan, $reader, $other] as $entity) {
            $em->persist($entity);
        }
        $em->flush();
        $detail = '/catalogue/'.$work->getId();

        $client->request('GET', '/?q=Autrice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('article h3', 'L’Atlas des quartiers');
        $client->request('GET', '/?q=9780140328721&type=dvd');
        self::assertSelectorTextContains('main', 'Aucune œuvre');
        $client->request('GET', $detail);
        self::assertSelectorTextContains('main', 'Médiathèque du Jardin : 1 en rayon');

        $client->loginUser($reader);
        $client->request('GET', $detail);
        $client->submitForm('Réserver cette œuvre');
        self::assertResponseRedirects('/espace', 303);
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'À retirer');
        self::assertSelectorTextContains('main', 'Médiathèque du Jardin');
        $client->request('GET', $detail);
        self::assertSelectorTextContains('main', 'Médiathèque du Jardin : 0 en rayon');

        $client->loginUser($other);
        $client->request('GET', '/espace');
        self::assertSelectorTextNotContains('main', 'L’Atlas des quartiers');
        $client->request('GET', '/gestion');
        self::assertResponseStatusCodeSame(403);
    }

    private function reader(string $label, MembershipPlan $plan): User
    {
        $reader = new User();
        $reader->email = $label.'@example.test';
        $reader->name = $label;
        $reader->plan = $plan;

        return $reader;
    }
}
