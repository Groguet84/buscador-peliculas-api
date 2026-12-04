<?php

namespace App\Tmdb;

use App\Dto\Query\MovieFilters;
use App\Dto\Query\MovieSearch;
use App\Dto\Response\Genre;
use App\Dto\Response\MovieDetail;
use App\Dto\Response\PaginatedResult;

/**
 * Casos de uso de la API: traduce nuestros filtros a parámetros de TMDB y devuelve DTOs.
 */
final readonly class MovieCatalog
{
    public const int TTL_GENRES = 86400;   // 24 h
    public const int TTL_DETAIL = 21600;   // 6 h
    public const int TTL_LISTS = 3600;     // 1 h

    public const string REGION = 'ES';

    /** Votos mínimos para fiarse de la nota (evita "10/10 con un voto") */
    public const int MIN_VOTES_FOR_RATING = 100;

    private const array SORT_MAP = [
        'popularity' => 'popularity.desc',
        'rating' => 'vote_average.desc',
        'release_date' => 'primary_release_date.desc',
    ];

    public function __construct(
        private TmdbClient $tmdb,
        private TmdbMapper $mapper,
    ) {
    }

    /**
     * @return list<Genre>
     */
    public function genres(): array
    {
        return $this->mapper->genres($this->tmdb->get('genre/movie/list', [], self::TTL_GENRES));
    }

    public function discover(MovieFilters $filters): PaginatedResult
    {
        $query = [
            'include_adult' => 'false',
            'sort_by' => self::SORT_MAP[$filters->sort],
            'page' => $filters->page,
        ];

        if ([] !== $filters->genreIds()) {
            $query['with_genres'] = implode(',', $filters->genreIds());
        }
        if (null !== $filters->yearFrom) {
            $query['primary_release_date.gte'] = $filters->yearFrom.'-01-01';
        }
        if (null !== $filters->yearTo) {
            $query['primary_release_date.lte'] = $filters->yearTo.'-12-31';
        }
        if (null !== $filters->minRating) {
            $query['vote_average.gte'] = $filters->minRating;
        }
        if (null !== $filters->minRating || 'rating' === $filters->sort) {
            $query['vote_count.gte'] = self::MIN_VOTES_FOR_RATING;
        }
        if (null !== $filters->maxRuntime) {
            $query['with_runtime.lte'] = $filters->maxRuntime;
        }
        if (null !== $filters->language) {
            $query['with_original_language'] = $filters->language;
        }

        return $this->mapper->paginatedMovies(
            $this->tmdb->get('discover/movie', $query, self::TTL_LISTS),
            $this->genres(),
        );
    }

    public function search(MovieSearch $search): PaginatedResult
    {
        return $this->mapper->paginatedMovies(
            $this->tmdb->get('search/movie', [
                'query' => trim($search->q),
                'include_adult' => 'false',
                'page' => $search->page,
            ], self::TTL_LISTS),
            $this->genres(),
        );
    }

    public function movie(int $id): MovieDetail
    {
        return $this->mapper->movieDetail(
            $this->tmdb->get('movie/'.$id, ['append_to_response' => 'credits,watch/providers'], self::TTL_DETAIL),
            self::REGION,
        );
    }
}
