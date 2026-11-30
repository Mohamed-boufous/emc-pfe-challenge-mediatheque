<?php

declare(strict_types=1);

namespace App\Console;

use App\Service\DemoData;
use App\Service\RuleViolation;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:demo:load', description: 'Charge la démonstration uniquement dans une base vierge et en mode démo.')]
final class LoadDemoCommand extends Command
{
    public function __construct(
        private DemoData $demo,
        #[Autowire('%env(bool:APP_DEMO)%')] private bool $enabled,
        #[Autowire('%env(DEMO_PASSWORD)%')] private string $password,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->enabled) {
            $output->writeln('Mode démo désactivé.');

            return Command::SUCCESS;
        }
        try {
            $loaded = $this->demo->load($this->password);
        } catch (RuleViolation $violation) {
            $output->writeln($violation->getMessage());

            return Command::FAILURE;
        }
        $output->writeln($loaded ? 'Démonstration chargée.' : 'Base déjà initialisée : les données ont été conservées.');

        return Command::SUCCESS;
    }
}
