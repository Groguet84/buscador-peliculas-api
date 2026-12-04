<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;

final class MovieDiscoverTest extends ApiTestCase
{
    public function testWithoutFiltersReturnsPopularMovies(): void
    {
        $data = $this->getJson('/api/movies');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $data['page']);
        self::assertSame(500, $data['totalPages'], 'TMDB no sirve más de 500 páginas');
        self::assertSame(17451, $data['totalResults']);
        self::assertCount(2, $data['results']);

        $query = $this->tmdb->requestsTo('discover/movie')[0]['query'];
        self::assertSame('popularity.desc', $query['sort_by']);
        self::assertSame('false', $query['include_adult']);
        self::assertSame('es-ES', $query['language']);
        self::assertArrayNotHasKey('vote_count.gte', $query);
    }

    public function testMapsMoviesToOurFormat(): void
    {
        $data = $this->getJson('/api/movies');

        self::assertSame([
            'id' => 603,
            'title' => 'Matrix',
            'originalTitle' => 'The Matrix',
            'originalLanguage' => 'en',
            'overview' => 'Thomas Anderson es un brillante programador...',
            'releaseDate' => '1999-03-31',
            'year' => 1999,
            'rating' => 8.2,
            'voteCount' => 26000,
            'posterUrl' => 'https://image.tmdb.org/t/p/w500/hEpWvX6Bp79eLxY1kX5ZZJcme5U.jpg',
            'genres' => [['id' => 28, 'name' => 'Acción'], ['id' => 878, 'name' => 'Ciencia ficción']],
        ], $data['results'][0]);

        // Película sin póster, sin fecha y con un género desconocido
        $incomplete = $data['results'][1];
        self::assertNull($incomplete['posterUrl']);
        self::assertNull($incomplete['releaseDate']);
        self::assertNull($incomplete['year']);
        self::assertSame([['id' => 18, 'name' => 'Drama']], $incomplete['genres']);
    }

    public function testTranslatesAllFiltersToTmdbParameters(): void
    {
        $this->getJson('/api/movies?genres=28,878&yearFrom=1990&yearTo=2005&minRating=7.5&maxRuntime=120&language=en&sort=rating&page=3');

        self::assertResponseIsSuccessful();
        $query = $this->tmdb->requestsTo('discover/movie')[0]['query'];
        self::assertSame('28,878', $query['with_genres']);
        self::assertSame('1990-01-01', $query['primary_release_date.gte']);
        self::assertSame('2005-12-31', $query['primary_release_date.lte']);
        self::assertSame('7.5', $query['vote_average.gte']);
        self::assertSame('100', $query['vote_count.gte']);
        self::assertSame('120', $query['with_runtime.lte']);
        self::assertSame('en', $query['with_original_language']);
        self::assertSame('vote_average.desc', $query['sort_by']);
        self::assertSame('3', $query['page']);
    }

    public function testSameFiltersAreServedFromCache(): void
    {
        $this->client->request('GET', '/api/movies?genres=28&minRating=7');
        $this->client->request('GET', '/api/movies?minRating=7&genres=28');
        $this->client->request('GET', '/api/movies?genres=28&minRating=8');

        self::assertCount(2, $this->tmdb->requestsTo('discover/movie'));
        self::assertCount(1, $this->tmdb->requestsTo('genre/movie/list'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFilters(): iterable
    {
        yield 'géneros mal formados' => ['genres=accion', 'genres'];
        yield 'año demasiado antiguo' => ['yearFrom=1700', 'yearFrom'];
        yield 'rango de años invertido' => ['yearFrom=2010&yearTo=2000', 'yearTo'];
        yield 'nota mayor que 10' => ['minRating=11', 'minRating'];
        yield 'duración negativa' => ['maxRuntime=-5', 'maxRuntime'];
        yield 'idioma no ISO 639-1' => ['language=english', 'language'];
        yield 'orden desconocido' => ['sort=title', 'sort'];
        yield 'página por encima de 500' => ['page=501', 'page'];
        yield 'año que no es un número' => ['yearFrom=abc', 'yearFrom'];
    }

    #[DataProvider('invalidFilters')]
    public function testRejectsInvalidFilters(string $queryString, string $field): void
    {
        $data = $this->getJson('/api/movies?'.$queryString);

        self::assertResponseStatusCodeSame(422);
        self::assertContains($field, array_column($data['violations'], 'propertyPath'));
        self::assertSame([], $this->tmdb->requests, 'No se debe llamar a TMDB con filtros inválidos');
    }
}
