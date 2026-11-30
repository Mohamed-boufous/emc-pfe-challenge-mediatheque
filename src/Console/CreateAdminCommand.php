<?php

declare(strict_types=1);

namespace App\Console;

use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:admin:create', description: 'Crée un compte administrateur depuis un terminal de confiance.')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private ValidatorInterface $validator,
        #[Autowire('%env(bool:APP_DEMO)%')] private bool $demo,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!$input->isInteractive() || $this->demo) {
            $io->error('Cette commande exige un terminal interactif et le mode hors démonstration.');

            return Command::INVALID;
        }

        $user = new User();
        $user->role = User::ADMIN;
        $user->email = trim((string) $io->ask('Adresse de connexion'));
        $user->name = trim((string) $io->ask('Nom affiché'));
        $errors = $this->validator->validate($user);
        if (count($errors) !== 0) {
            $io->error('Le nom ou l’adresse est invalide, ou le compte existe déjà.');

            return Command::INVALID;
        }

        $question = (new Question('Mot de passe (12 à 72 octets) : '))->setHidden(true)->setHiddenFallback(false);
        $password = $this->getHelper('question')->ask($input, $output, $question);
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            $io->error('Choisissez un mot de passe de 12 à 72 octets.');

            return Command::INVALID;
        }

        $user->setPasswordHash($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            $io->error('Un compte utilise déjà cette adresse.');

            return Command::FAILURE;
        }
        $io->success('Compte administrateur créé.');

        return Command::SUCCESS;
    }
}
