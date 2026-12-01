<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminTest extends WebTestCase
{
    public function testAnonymousVisitorCannotAccessAdministration(): void
    {
        $client = self::createClient();
        $client->request('GET', '/admin');
        self::assertResponseRedirects('http://localhost/connexion');
    }

    public function testLibrarianCanLogInAndCatalogAWorkButCannotManageAccounts(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get('doctrine')->getManager();
        DatabaseTestCase::clearTestDatabase($em);
        $staff = new User();
        $staff->name = 'Bibliothécaire de test';
        $staff->email = 'personnel@example.test';
        $staff->role = User::LIBRARIAN;
        $password = bin2hex(random_bytes(14));
        $staff->setPasswordHash(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($staff, $password));
        $em->persist($staff);
        $em->flush();

        $client->request('GET', '/admin');
        $client->followRedirect();
        $client->submitForm('Se connecter', ['_username' => $staff->email, '_password' => $password]);
        self::assertResponseRedirects();
        $client->followRedirect();
        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $router = self::getContainer()->get('router');
        $crawler = $client->request('GET', $router->generate('admin_work_new'));
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form.ea-new-form')->form(['Work[title]' => 'Atlas de test', 'Work[kind]' => 'book']);
        $client->submit($form);
        self::assertResponseRedirects();
        $db = self::getContainer()->get('doctrine')->getConnection();
        self::assertSame('Atlas de test', $db->fetchOne('SELECT title FROM work'));

        $client->request('GET', $router->generate('admin_user_index'));
        self::assertResponseStatusCodeSame(403);

        $crawler = $client->request('GET', $router->generate('admin_work_index'));
        $client->submit($crawler->filter('form[action="/deconnexion"]')->first()->form());
        self::assertResponseRedirects('/');
        $client->request('GET', '/admin');
        self::assertResponseRedirects('http://localhost/connexion');
    }

    public function testAdministratorCanCreateAPlanAndAReaderWithAHashedPassword(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get('doctrine')->getManager();
        DatabaseTestCase::clearTestDatabase($em);
        $admin = new User();
        $admin->name = 'Administration de test';
        $admin->email = 'admin@example.test';
        $admin->role = User::ADMIN;
        $em->persist($admin);
        $em->flush();
        $client->loginUser($admin);

        $crawler = $client->request('GET', '/admin/plan/new');
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('form.ea-new-form')->form([
            'MembershipPlan[name]' => 'Formule de test', 'MembershipPlan[maxLoans]' => '4', 'MembershipPlan[loanDays]' => '15',
        ]));
        self::assertResponseRedirects();
        $id = self::getContainer()->get('doctrine')->getConnection()->fetchOne('SELECT id FROM membership_plan');

        $crawler = $client->request('GET', '/admin/user/new');
        self::assertResponseIsSuccessful();
        $password = bin2hex(random_bytes(16));
        $client->submit($crawler->filter('form.ea-new-form')->form([
            'User[name]' => 'Lecteur fictif', 'User[email]' => 'membre@example.test', 'User[role]' => User::MEMBER,
            'User[plan]' => (string) $id, 'User[plainPassword]' => $password,
        ]));
        self::assertResponseRedirects();
        $user = self::getContainer()->get('doctrine')->getRepository(User::class)->findOneBy(['email' => 'membre@example.test']);
        self::assertSame(4, $user->plan->maxLoans);
        self::assertNotSame($password, $user->getPassword());
        self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, $password));
    }
}
