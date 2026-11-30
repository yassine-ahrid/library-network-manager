<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CatalogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController extends AbstractController
{
    #[Route('/', name: 'catalog', methods: ['GET'])]
    public function index(Request $request, CatalogRepository $catalog): Response
    {
        $term = trim($request->query->getString('q'));

        return $this->render('catalog/index.html.twig', [
            'term' => $term,
            'copies' => $catalog->search($term),
        ]);
    }
}
