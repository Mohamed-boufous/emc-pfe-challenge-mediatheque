<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateAdminCommandTest extends DatabaseTestCase
{
    public function testInteractiveBootstrapStoresOnlyAHashAndRejectsDuplicateAccounts(): void
    {
        $app = new Application(self::$kernel);
        $tester = new CommandTester($app->find('app:admin:create'));
        $password = bin2hex(random_bytes(12));
        $tester->setInputs(['admin@example.test', 'Administration', $password]);
        self::assertSame(Command::SUCCESS, $tester->execute([]));
        $user = $this->em->getRepository(User::class)->findOneBy(['role' => User::ADMIN]);
        self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, $password));
        self::assertStringNotContainsString($password, $tester->getDisplay());

        $tester->setInputs(['admin@example.test', 'Autre compte']);
        self::assertSame(Command::INVALID, $tester->execute([]));
        self::assertSame(1, $this->em->getRepository(User::class)->count());
    }
}
