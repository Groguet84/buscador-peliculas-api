<?php

namespace App\Tmdb;

use App\Dto\Response\CastMember;
use App\Dto\Response\Genre;
use App\Dto\Response\MovieDetail;
use App\Dto\Response\MovieSummary;
use App\Dto\Response\PaginatedResult;
use App\Dto\Response\WatchProvider;
use App\Dto\Response\WatchProviders;

/**
 * Convierte el JSON de TMDB en los DTOs que expone la API.
 */
final class TmdbMapper
{
    public const string IMAGE_BASE_URL = 'https://image.tmdb.org/t/p/';
    public const int CAST_LIMIT = 10;
    /** TMDB no devuelve páginas por encima de la 500 */
    public const int MAX_PAGES = 500;

    /**
     * @param array<string, mixed> $data respuesta de /genre/movie/list
     *
     * @return list<Genre>
     */
    public function genres(array $data): array
    {
        return array_map(
            static fn (array $g): Genre => new Genre((int) $g['id'], (string) $g['name']),
            $data['genres'] ?? [],
        );
    }

    /**
     * @param array<string, mixed> $data   respuesta paginada de /discover/movie o /search/movie
     * @param list<Genre>          $genres catálogo de géneros, para pasar de genre_ids a nombres
     */
    public function paginatedMovies(array $data, array $genres): PaginatedResult
    {
        $genresById = [];
        foreach ($genres as $genre) {
            $genresById[$genre->id] = $genre;
        }

        return new PaginatedResult(
            page: (int) ($data['page'] ?? 1),
            totalPages: min((int) ($data['total_pages'] ?? 0), self::MAX_PAGES),
            totalResults: (int) ($data['total_results'] ?? 0),
            results: array_map(fn (array $m): MovieSummary => $this->movieSummary($m, $genresById), $data['results'] ?? []),
        );
    }

    /**
     * @param array<string, mixed> $m          película de una lista de TMDB
     * @param array<int, Genre>    $genresById
     */
    public function movieSummary(array $m, array $genresById): MovieSummary
    {
        $releaseDate = self::nullIfEmpty($m['release_date'] ?? null);

        return new MovieSummary(
            id: (int) $m['id'],
            title: (string) ($m['title'] ?? ''),
            originalTitle: (string) ($m['original_title'] ?? ''),
            originalLanguage: (string) ($m['original_language'] ?? ''),
            overview: (string) ($m['overview'] ?? ''),
            releaseDate: $releaseDate,
            year: self::year($releaseDate),
            rating: round((float) ($m['vote_average'] ?? 0), 1),
            voteCount: (int) ($m['vote_count'] ?? 0),
            posterUrl: self::image($m['poster_path'] ?? null, 'w500'),
            genres: array_values(array_filter(array_map(
                static fn (int $id): ?Genre => $genresById[$id] ?? null,
                $m['genre_ids'] ?? [],
            ))),
        );
    }

    /**
     * @param array<string, mixed> $m respuesta de /movie/{id}?append_to_response=credits,watch/providers
     */
    public function movieDetail(array $m, string $region): MovieDetail
    {
        $releaseDate = self::nullIfEmpty($m['release_date'] ?? null);

        return new MovieDetail(
            id: (int) $m['id'],
            title: (string) ($m['title'] ?? ''),
            originalTitle: (string) ($m['original_title'] ?? ''),
            originalLanguage: (string) ($m['original_language'] ?? ''),
            overview: (string) ($m['overview'] ?? ''),
            tagline: self::nullIfEmpty($m['tagline'] ?? null),
            releaseDate: $releaseDate,
            year: self::year($releaseDate),
            runtime: ($m['runtime'] ?? 0) > 0 ? (int) $m['runtime'] : null,
            rating: round((float) ($m['vote_average'] ?? 0), 1),
            voteCount: (int) ($m['vote_count'] ?? 0),
            posterUrl: self::image($m['poster_path'] ?? null, 'w500'),
            backdropUrl: self::image($m['backdrop_path'] ?? null, 'w1280'),
            genres: $this->genres($m),
            cast: array_map(
                static fn (array $c): CastMember => new CastMember(
                    id: (int) $c['id'],
                    name: (string) $c['name'],
                    character: self::nullIfEmpty($c['character'] ?? null),
                    profileUrl: self::image($c['profile_path'] ?? null, 'w185'),
                ),
                \array_slice($m['credits']['cast'] ?? [], 0, self::CAST_LIMIT),
            ),
            watchProviders: $this->watchProviders($m['watch/providers']['results'][$region] ?? [], $region),
        );
    }

    /**
     * @param array<string, mixed> $p entrada de una región en watch/providers.results
     */
    private function watchProviders(array $p, string $region): WatchProviders
    {
        $list = static fn (string $type): array => array_map(
            static fn (array $wp): WatchProvider => new WatchProvider(
                id: (int) $wp['provider_id'],
                name: (string) $wp['provider_name'],
                logoUrl: self::image($wp['logo_path'] ?? null, 'w92'),
            ),
            $p[$type] ?? [],
        );

        return new WatchProviders(
            region: $region,
            link: self::nullIfEmpty($p['link'] ?? null),
            flatrate: $list('flatrate'),
            free: $list('free'),
            ads: $list('ads'),
            rent: $list('rent'),
            buy: $list('buy'),
        );
    }

    private static function image(?string $path, string $size): ?string
    {
        return null === $path || '' === $path ? null : self::IMAGE_BASE_URL.$size.$path;
    }

    private static function year(?string $date): ?int
    {
        return null !== $date && preg_match('/^(\d{4})/', $date, $m) ? (int) $m[1] : null;
    }

    private static function nullIfEmpty(mixed $value): ?string
    {
        return null === $value || '' === $value ? null : (string) $value;
    }
}
