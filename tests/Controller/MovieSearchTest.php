<?php

namespace App\Tests\Controller;

final class MovieSearchTest extends ApiTestCase
{
    public function testSearchesByTitle(): void
    {
        $data = $this->getJson('/api/movies/search?q=%20matrix%20&page=2');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $data['totalResults']);
        self::assertSame('Matrix', $data['results'][0]['title']);

        $query = $this->tmdb->requestsTo('search/movie')[0]['query'];
        self::assertSame('matrix', $query['query']);
        self::assertSame('2', $query['page']);
        self::assertSame('es-ES', $query['language']);
    }

    public function testRequiresSearchText(): void
    {
        $this->client->request('GET', '/api/movies/search?q=');

        self::assertResponseStatusCodeSame(422);
        self::assertSame([], $this->tmdb->requests);
    }

    public function testRequiresQueryParameter(): void
    {
        $this->client->request('GET', '/api/movies/search');

        self::assertResponseStatusCodeSame(422);
        self::assertSame([], $this->tmdb->requests);
    }
}
