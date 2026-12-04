<?php

namespace App\Controller;

use App\Dto\Query\MovieFilters;
use App\Dto\Query\MovieSearch;
use App\Tmdb\MovieCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/movies', format: 'json')]
final class MovieController extends AbstractController
{
    public function __construct(
        private readonly MovieCatalog $catalog,
    ) {
    }

    /**
     * Explorar con filtros: género, años, nota mínima, duración máxima, idioma original.
     */
    #[Route('', name: 'api_movies_discover', methods: ['GET'])]
    #[Cache(maxage: MovieCatalog::TTL_LISTS, public: true)]
    public function discover(#[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] MovieFilters $filters = new MovieFilters()): JsonResponse
    {
        return $this->json($this->catalog->discover($filters));
    }

    /**
     * Buscar por título (TMDB no permite combinar la búsqueda de texto con los filtros).
     */
    #[Route('/search', name: 'api_movies_search', methods: ['GET'])]
    #[Cache(maxage: MovieCatalog::TTL_LISTS, public: true)]
    public function search(#[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] MovieSearch $search): JsonResponse
    {
        return $this->json($this->catalog->search($search));
    }

    #[Route('/{id}', name: 'api_movies_show', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    #[Cache(maxage: MovieCatalog::TTL_DETAIL, public: true)]
    public function show(int $id): JsonResponse
    {
        return $this->json($this->catalog->movie($id));
    }
}
