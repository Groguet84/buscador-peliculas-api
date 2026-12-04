<?php

namespace App\Tests\Tmdb;

use App\Dto\Response\Genre;
use App\Tmdb\TmdbMapper;
use PHPUnit\Framework\TestCase;

final class TmdbMapperTest extends TestCase
{
    private TmdbMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new TmdbMapper();
    }

    public function testMovieDetailWithoutOptionalDataUsesNullsAndEmptyLists(): void
    {
        $detail = $this->mapper->movieDetail([
            'id' => 1,
            'title' => 'Inédita',
            'original_title' => 'Inédita',
            'original_language' => 'es',
            'overview' => '',
            'tagline' => '',
            'release_date' => '',
            'runtime' => 0,
            'poster_path' => null,
            'backdrop_path' => null,
            'genres' => [],
            'vote_average' => 0,
            'vote_count' => 0,
        ], 'ES');

        self::assertNull($detail->tagline);
        self::assertNull($detail->releaseDate);
        self::assertNull($detail->year);
        self::assertNull($detail->runtime);
        self::assertNull($detail->posterUrl);
        self::assertSame([], $detail->cast);
        self::assertNull($detail->watchProviders->link);
        self::assertSame([], $detail->watchProviders->flatrate);
    }

    public function testPaginatedMoviesDropsUnknownGenresAndCapsPages(): void
    {
        $result = $this->mapper->paginatedMovies([
            'page' => 2,
            'total_pages' => 1000,
            'total_results' => 20000,
            'results' => [['id' => 5, 'title' => 'X', 'genre_ids' => [35, 1], 'vote_average' => 6.666]],
        ], [new Genre(35, 'Comedia')]);

        self::assertSame(2, $result->page);
        self::assertSame(500, $result->totalPages);
        self::assertEquals([new Genre(35, 'Comedia')], $result->results[0]->genres);
        self::assertSame(6.7, $result->results[0]->rating);
    }
}
