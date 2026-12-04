<?php

namespace App\Controller;

use App\Tmdb\MovieCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/genres', format: 'json')]
final class GenreController extends AbstractController
{
    #[Route('', name: 'api_genres', methods: ['GET'])]
    #[Cache(maxage: MovieCatalog::TTL_GENRES, public: true)]
    public function list(MovieCatalog $catalog): JsonResponse
    {
        return $this->json($catalog->genres());
    }
}
