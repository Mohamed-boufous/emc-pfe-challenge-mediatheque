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
        $kinds = Work::KINDS;
        $selected = array_values(array_filter(
            explode(',', $request->query->getString('type')),
            static fn (string $kind): bool => in_array($kind, $kinds, true),
        ));

        return $this->render('catalog/index.html.twig', $catalog->search($term, $selected, $request->query->getInt('page', 1)) + [
            'term' => $term, 'selected' => $selected, 'kinds' => $kinds, 'labels' => array_flip($kinds),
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
