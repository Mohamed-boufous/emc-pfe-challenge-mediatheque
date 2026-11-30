<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\Reports;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::LIBRARIAN)]
final class ReportsController extends AbstractController
{
    #[Route('/gestion/statistiques', name: 'staff_reports', methods: ['GET'])]
    public function __invoke(Request $request, Reports $reports): Response
    {
        $days = $request->query->getInt('jours', 30);

        return $this->render('staff/reports.html.twig', $reports->circulation(in_array($days, [30, 90, 365], true) ? $days : 30));
    }
}
