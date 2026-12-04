<?php

namespace App\Dto\Query;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Filtros de GET /api/movies (se traducen a /discover/movie de TMDB).
 */
final readonly class MovieFilters
{
    public const array SORTS = ['popularity', 'rating', 'release_date'];

    public function __construct(
        /** IDs de género separados por comas: la película debe tenerlos todos */
        #[Assert\Regex('/^\d+(,\d+)*$/', message: 'Usa IDs de género separados por comas, p. ej. "28,12".')]
        public ?string $genres = null,

        #[Assert\Range(min: 1874, max: 2100)]
        public ?int $yearFrom = null,

        #[Assert\Range(min: 1874, max: 2100)]
        #[Assert\GreaterThanOrEqual(propertyPath: 'yearFrom', message: 'yearTo debe ser mayor o igual que yearFrom.')]
        public ?int $yearTo = null,

        #[Assert\Range(min: 0, max: 10)]
        public ?float $minRating = null,

        /** Duración máxima en minutos */
        #[Assert\Range(min: 1, max: 1000)]
        public ?int $maxRuntime = null,

        /** Idioma original, código ISO 639-1 (en, es, ja…) */
        #[Assert\Regex('/^[a-z]{2}$/', message: 'Usa un código de idioma ISO 639-1 en minúsculas, p. ej. "en".')]
        public ?string $language = null,

        #[Assert\Choice(choices: self::SORTS)]
        public string $sort = 'popularity',

        /** TMDB no sirve más allá de la página 500 */
        #[Assert\Range(min: 1, max: 500)]
        public int $page = 1,
    ) {
    }

    /**
     * @return list<int>
     */
    public function genreIds(): array
    {
        return null === $this->genres ? [] : array_map(intval(...), explode(',', $this->genres));
    }
}
