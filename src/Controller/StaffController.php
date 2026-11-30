<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Loan;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Entity\User;
use App\Service\Circulation;
use App\Service\RuleViolation;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::LIBRARIAN)]
final class StaffController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private Circulation $circulation)
    {
    }

    #[Route('/gestion', name: 'staff', methods: ['GET'])]
    public function index(Request $request, ClockInterface $clock): Response
    {
        $loanPage = max(1, min(1000, $request->query->getInt('prets', 1)));
        $holdPage = max(1, min(1000, $request->query->getInt('reservations', 1)));
        $loans = $this->em->getRepository(Loan::class)->findBy(['closedAt' => null], ['dueAt' => 'ASC', 'id' => 'ASC'], 31, ($loanPage - 1) * 30);
        $holds = $this->em->getRepository(Reservation::class)->findBy(['resolvedAt' => null], ['id' => 'ASC'], 31, ($holdPage - 1) * 30);

        return $this->render('staff/index.html.twig', [
            'loans' => array_slice($loans, 0, 30), 'loanPage' => $loanPage, 'moreLoans' => count($loans) > 30,
            'holds' => array_slice($holds, 0, 30), 'holdPage' => $holdPage, 'moreHolds' => count($holds) > 30,
            'transfers' => $this->em->getRepository(Transfer::class)->findBy([], ['id' => 'DESC'], 15),
            'sites' => $this->em->getRepository(Site::class)->findBy([], ['name' => 'ASC']),
            'now' => $clock->now(),
        ]);
    }

    #[Route('/gestion/actions/{action}', name: 'staff_action', requirements: ['action' => 'borrow|return|renew|cancel|move|condition|refresh'], methods: ['POST'])]
    public function update(string $action, Request $request): Response
    {
        $input = $request->request;
        if (!$this->isCsrfTokenValid('staff-action', $input->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            match ($action) {
                'borrow' => $this->circulation->borrow($this->copyId($input->getString('barcode')), $this->memberId($input->getString('email'))),
                'return' => $this->circulation->closeLoan($input->getInt('id'), $input->getString('condition')),
                'renew' => $this->circulation->renew($input->getInt('id')),
                'cancel' => $this->circulation->cancel($input->getInt('id')),
                'move' => $this->circulation->transfer($this->copyId($input->getString('barcode')), $input->getInt('site')),
                'condition' => $this->circulation->changeCondition($this->copyId($input->getString('barcode')), $input->getString('condition')),
                'refresh' => $this->circulation->refreshReservations($input->getInt('id')),
            };
            $this->addFlash('success', 'Opération enregistrée.');
        } catch (RuleViolation $violation) {
            $this->addFlash('error', $violation->getMessage());
        }

        return $this->redirectToRoute('staff', status: Response::HTTP_SEE_OTHER);
    }

    private function copyId(string $barcode): int
    {
        $id = $this->em->getConnection()->fetchOne('SELECT id FROM copy WHERE barcode = ?', [trim($barcode)]);
        if ($id === false) {
            throw new RuleViolation('Code d’inventaire introuvable.');
        }

        return (int) $id;
    }

    private function memberId(string $email): int
    {
        $id = $this->em->getConnection()->fetchOne('SELECT id FROM library_user WHERE email = ? AND role = ?', [trim($email), User::MEMBER]);
        if ($id === false) {
            throw new RuleViolation('Adhérent introuvable.');
        }

        return (int) $id;
    }
}
