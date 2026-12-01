<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Work;
use App\Service\Catalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController extends AbstractController
{
    #[Route('/', name: 'catalog', methods: ['GET'])]
    public function index(Request $request, Catalog $catalog): Response
    {
        $term = mb_substr(trim($request->query->getString('q')), 0, 100);
        $kind = $request->query->getString('type');
        if (!in_array($kind, Work::KINDS, true)) {
            $kind = '';
        }

        return $this->render('catalog/index.html.twig', $catalog->search($term, $kind, $request->query->getInt('page', 1)) + [
            'term' => $term, 'kind' => $kind, 'kinds' => Work::KINDS, 'labels' => array_flip(Work::KINDS),
        ]);
    }

    #[Route('/catalogue/{id}', name: 'catalog_detail', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detail(int $id, Catalog $catalog): Response
    {
        $work = $catalog->detail($id);
        if ($work === null) {
            throw $this->createNotFoundException();
        }

        return $this->render('catalog/detail.html.twig', ['work' => $work, 'labels' => array_flip(Work::KINDS)]);
    }
}
