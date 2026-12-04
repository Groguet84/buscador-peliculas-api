<?php

namespace App\Tests\Controller;

final class GenreControllerTest extends ApiTestCase
{
    public function testListsGenresInSpanish(): void
    {
        $data = $this->getJson('/api/genres');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertContains(['id' => 878, 'name' => 'Ciencia ficción'], $data);

        $request = $this->tmdb->requestsTo('genre/movie/list')[0];
        self::assertSame('es-ES', $request['query']['language']);
        self::assertContains('Authorization: Bearer test-token', $request['headers']);
    }

    public function testSendsHttpCacheHeaders(): void
    {
        $this->client->request('GET', '/api/genres');

        $cacheControl = $this->client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertStringContainsString('max-age=86400', $cacheControl);
    }

    public function testSecondRequestIsServedFromCache(): void
    {
        $this->client->request('GET', '/api/genres');
        $this->client->request('GET', '/api/genres');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->tmdb->requestsTo('genre/movie/list'));
    }

    public function testAllowsCorsFromLocalhost(): void
    {
        $this->client->request('GET', '/api/genres', server: ['HTTP_ORIGIN' => 'http://localhost:54321']);

        self::assertResponseHeaderSame('Access-Control-Allow-Origin', 'http://localhost:54321');
    }
}
