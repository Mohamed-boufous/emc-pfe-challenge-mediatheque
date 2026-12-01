<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\BookImport;
use App\Service\RuleViolation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::LIBRARIAN)]
final class ImportController extends AbstractController
{
    #[Route('/gestion/import-isbn', name: 'staff_import', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, BookImport $import): Response
    {
        $raw = '';
        $workId = null;
        $error = null;
        $results = [];
        if ($request->isMethod('POST')) {
            $input = $request->request;
            if (!$this->isCsrfTokenValid('isbn-import', $input->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $raw = $input->getString('isbns');
            if (trim($input->getString('work')) !== '') {
                $workId = $input->getInt('work') ?: null;
            }
            try {
                if (strlen($raw) > 2048) {
                    throw new RuleViolation('La saisie dépasse la longueur autorisée.');
                }
                $parts = preg_split('/[\r\n,;]+/', $raw);
                $entries = array_values(array_filter(array_map(trim(...), $parts), static fn (string $value): bool => $value !== ''));
                $results = $import->import($entries, $workId);
            } catch (RuleViolation $violation) {
                $error = $violation->getMessage();
            }
        }

        return $this->render('staff/import.html.twig', [
            'raw' => mb_substr($raw, 0, 2048), 'workId' => $workId, 'results' => $results,
            'error' => $error, 'limit' => BookImport::MAX_BATCH,
        ]);
    }
}
