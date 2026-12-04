<?php

namespace App\Dto\Query;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Parámetros de GET /api/movies/search (búsqueda por título en /search/movie de TMDB).
 */
final readonly class MovieSearch
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        public string $q = '',

        #[Assert\Range(min: 1, max: 500)]
        public int $page = 1,
    ) {
    }
}
