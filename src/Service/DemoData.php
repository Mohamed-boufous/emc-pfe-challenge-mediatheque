<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Contribution;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\MembershipPlan;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Entity\User;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DemoData
{
    private const PLACES = [
        'du littoral', 'de la kasbah', 'de la vallée', 'des dunes', 'de la médina', 'du vieux port',
        'des montagnes', 'de la rivière', 'des jardins', 'de l’oasis', 'des îles', 'de la corniche',
    ];

    private const SERIES = [
        ['Atlas', 'book'], ['Les Carnets', 'book'], ['Balades', 'book'], ['Poèmes', 'book'], ['La Cuisine', 'book'],
        ['Les Savants', 'book'], ['Architectures', 'book'], ['Portraits', 'book'], ['Chroniques', 'book'],
        ['Nouvelles', 'book'], ['Le Mystère', 'comic'], ['L’Exploratrice', 'comic'], ['Contes', 'comic'],
        ['Les Veilleurs', 'comic'], ['Par-delà les chemins', 'comic'], ['Images', 'dvd'], ['Mémoire', 'dvd'],
        ['Rencontres', 'dvd'], ['À la découverte', 'dvd'], ['Une saison', 'dvd'],
    ];

    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher, private ClockInterface $clock)
    {
    }

    public function load(string $password): bool
    {
        if (strlen($password) < 12 || strlen($password) > 128) {
            throw new RuleViolation('Configurez DEMO_PASSWORD (12 à 128 caractères).');
        }
        $connection = $this->em->getConnection();
        if ((int) $connection->fetchOne("SELECT GET_LOCK('emc_demo_seed', 10)") !== 1) {
            throw new RuleViolation('Une autre initialisation de la démonstration est en cours.');
        }

        try {
            return $this->em->wrapInTransaction(function () use ($password): bool {
                foreach ([Work::class, User::class, Site::class, MembershipPlan::class] as $entity) {
                    if ($this->em->getRepository($entity)->count() > 0) {
                        return false;
                    }
                }

                $port = $this->site('PORT', 'Médiathèque du Port', 'Quartier du port — site fictif');
                $garden = $this->site('JARDIN', 'Médiathèque du Jardin', 'Quartier des jardins — site fictif');
                $discovery = $this->plan('Découverte', 3, 14);
                $passion = $this->plan('Passion', 6, 21);
                $this->account('admin', 'Administration de démonstration', User::ADMIN, $password);
                $this->account('bibliothecaire', 'Bibliothécaire de démonstration', User::LIBRARIAN, $password);
                $main = $this->account('adherent', 'Adhérent de démonstration', User::MEMBER, $password, $discovery);
                $second = $this->account('adherent2', 'Deuxième adhérent', User::MEMBER, $password, $passion);
                $third = $this->account('adherent3', 'Troisième adhérent', User::MEMBER, $password, $discovery);

                $copies = $this->catalog($port, $garden);
                $this->circulation($copies, $main, $second, $third, $port);

                return true;
            });
        } finally {
            $connection->fetchOne("SELECT RELEASE_LOCK('emc_demo_seed')");
        }
    }

    private function site(string $code, string $name, string $address): Site
    {
        $site = new Site();
        $site->code = $code;
        $site->name = $name;
        $site->address = $address;
        $this->em->persist($site);

        return $site;
    }

    private function plan(string $name, int $maxLoans, int $days): MembershipPlan
    {
        $plan = new MembershipPlan();
        $plan->name = $name;
        $plan->maxLoans = $maxLoans;
        $plan->loanDays = $days;
        $this->em->persist($plan);

        return $plan;
    }

    private function account(string $login, string $name, string $role, string $password, ?MembershipPlan $plan = null): User
    {
        $user = new User();
        $user->email = $login.'@example.test';
        $user->name = $name;
        $user->role = $role;
        $user->plan = $plan;
        $user->setPasswordHash($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);

        return $user;
    }

    /** @return list<Copy> */
    private function catalog(Site $port, Site $garden): array
    {
        $publishers = ['Atelier des cartes', 'Éditions du rivage', 'Collectif des jardins', 'Studio du phare'];
        $copies = [];
        $index = 0;
        foreach (self::SERIES as [$series, $kind]) {
            foreach (self::PLACES as $place) {
                ++$index;
                $work = new Work();
                $work->title = $series.' '.$place;
                $work->kind = $kind;
                $work->summary = "Une publication de démonstration sur la vie, les paysages et les récits $place.";
                $this->em->persist($work);

                $edition = new Edition();
                $edition->work = $work;
                $edition->publisher = $publishers[$index % count($publishers)];
                $contributor = new Contribution();
                $contributor->name = ['Camille du Rivage', 'Ariane du Jardin', 'Sam du Phare'][$index % 3];
                $edition->addContribution($contributor);
                $this->em->persist($edition);

                $site = $index % 2 === 1 ? $port : $garden;
                $copies[] = $this->makeCopy($edition, $site, sprintf('MED-%04d', $index));
                if ($index % 7 === 0) {
                    $otherEdition = new Edition();
                    $otherEdition->work = $work;
                    $otherEdition->publisher = 'Collection bilingue du réseau';
                    $translator = new Contribution();
                    $translator->name = 'Équipe de traduction de démonstration';
                    $translator->role = 'translator';
                    $otherEdition->addContribution($translator);
                    $this->em->persist($otherEdition);
                    $this->makeCopy($otherEdition, $site === $port ? $garden : $port, sprintf('MED-%04d-B', $index));
                }
            }
        }

        return $copies;
    }

    private function makeCopy(Edition $edition, Site $site, string $barcode): Copy
    {
        $copy = new Copy();
        $copy->edition = $edition;
        $copy->site = $site;
        $copy->barcode = $barcode;
        $this->em->persist($copy);

        return $copy;
    }

    /** @param list<Copy> $copies */
    private function circulation(array $copies, User $main, User $second, User $third, Site $port): void
    {
        $now = $this->clock->now()->setTimezone(new \DateTimeZone('UTC'));
        $ongoing = $now->modify('-8 days');
        $overdue = $now->modify('-25 days');
        $this->em->persist(new Loan($main, $copies[0], $ongoing, $ongoing->modify('+14 days'), 14));
        $this->em->persist(new Loan($second, $copies[1], $overdue, $overdue->modify('+21 days'), 21));
        foreach (range(9, 36) as $index) {
            $borrowed = $now->modify(sprintf('-%d days', 12 + $index));
            $loan = new Loan($main, $copies[$index], $borrowed, $borrowed->modify('+14 days'), 14);
            $late = $index % 8 === 0;
            $loan->closedAt = $borrowed->modify($late ? '+16 days' : '+4 days');
            $loan->outcome = 'returned';
            $loan->penaltyCents = $late ? 2 * Circulation::LATE_DAY_CENTS : 0;
            $this->em->persist($loan);
        }
        $first = new Reservation($second, $copies[0]->edition->work, $now->modify('-3 days'));
        $next = new Reservation($third, $copies[0]->edition->work, $now->modify('-2 days'));
        $held = new Reservation($main, $copies[3]->edition->work, $now->modify('-1 day'));
        $held->heldCopy = $copies[3];
        $held->expiresAt = $now->modify('+48 hours');
        $copies[4]->condition = Copy::DAMAGED;
        $this->em->persist($first);
        $this->em->persist($next);
        $this->em->persist($held);
        $this->em->persist(new Transfer($copies[5], $port, $copies[5]->site, $now->modify('-3 days')));
    }
}
