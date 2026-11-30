<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Loan;
use App\Entity\Reservation;
use App\Entity\User;
use App\Service\Circulation;
use App\Service\RuleViolation;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::MEMBER)]
final class MemberController extends AbstractController
{
    #[Route('/espace', name: 'member_dashboard', methods: ['GET'])]
    public function index(#[CurrentUser] User $member, Request $request, EntityManagerInterface $em, ClockInterface $clock): Response
    {
        $page = max(1, min(1000, $request->query->getInt('historique', 1)));
        $history = $em->createQueryBuilder()->select('l')->from(Loan::class, 'l')
            ->where('l.member = :member AND l.closedAt IS NOT NULL')->setParameter('member', $member)
            ->orderBy('l.closedAt', 'DESC')->addOrderBy('l.id', 'DESC')->setFirstResult(($page - 1) * 20)
            ->setMaxResults(21)->getQuery()->getResult();

        return $this->render('member/index.html.twig', [
            'loans' => $em->getRepository(Loan::class)->findBy(['member' => $member, 'closedAt' => null], ['dueAt' => 'ASC']),
            'reservations' => $em->getRepository(Reservation::class)->findBy(['member' => $member, 'resolvedAt' => null], ['id' => 'ASC']),
            'history' => array_slice($history, 0, 20), 'page' => $page, 'more' => count($history) > 20,
            'now' => $clock->now(),
        ]);
    }

    #[Route('/espace/{action}/{id}', name: 'member_action', requirements: ['action' => 'reserver|annuler|prolonger', 'id' => '\d+'], methods: ['POST'])]
    public function action(string $action, int $id, #[CurrentUser] User $member, Request $request, Circulation $circulation): Response
    {
        if (!$this->isCsrfTokenValid("member-$action-$id", $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            match ($action) {
                'reserver' => $circulation->reserve($id, $member->getId()),
                'annuler' => $circulation->cancel($id, $member->getId()),
                'prolonger' => $circulation->renew($id, $member->getId()),
            };
            $this->addFlash('success', 'Opération enregistrée.');
        } catch (RuleViolation $violation) {
            $this->addFlash('error', $violation->getMessage());
        }

        return $this->redirectToRoute('member_dashboard', status: Response::HTTP_SEE_OTHER);
    }
}
