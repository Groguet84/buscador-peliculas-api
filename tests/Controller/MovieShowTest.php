<?php

namespace App\Tests\Controller;

use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\Response\MockResponse;

final class MovieShowTest extends ApiTestCase
{
    public function testShowsMovieDetail(): void
    {
        $data = $this->getJson('/api/movies/603');

        self::assertResponseIsSuccessful();
        self::assertSame('Matrix', $data['title']);
        self::assertSame('Bienvenido al mundo real.', $data['tagline']);
        self::assertStringStartsWith('Thomas Anderson', $data['overview']);
        self::assertSame(136, $data['runtime']);
        self::assertSame(1999, $data['year']);
        self::assertSame('https://image.tmdb.org/t/p/w500/hEpWvX6Bp79eLxY1kX5ZZJcme5U.jpg', $data['posterUrl']);
        self::assertSame('https://image.tmdb.org/t/p/w1280/fNG7i7RqMErkcqhohV2a6cV1Ehy.jpg', $data['backdropUrl']);
        self::assertSame([['id' => 28, 'name' => 'Acción'], ['id' => 878, 'name' => 'Ciencia ficción']], $data['genres']);

        $query = $this->tmdb->requestsTo('movie/603')[0]['query'];
        self::assertSame('credits,watch/providers', $query['append_to_response']);
        self::assertSame('es-ES', $query['language']);
    }

    public function testIncludesTopTenCast(): void
    {
        $data = $this->getJson('/api/movies/603');

        self::assertCount(10, $data['cast']);
        self::assertSame([
            'id' => 6384,
            'name' => 'Keanu Reeves',
            'character' => 'Neo',
            'profileUrl' => 'https://image.tmdb.org/t/p/w185/4D0PpNI0kmP58hgrwGC3wCjxhnm.jpg',
        ], $data['cast'][0]);
        self::assertNull($data['cast'][1]['profileUrl']);
    }

    public function testIncludesOnlySpanishWatchProviders(): void
    {
        $providers = $this->getJson('/api/movies/603')['watchProviders'];

        self::assertSame('ES', $providers['region']);
        self::assertSame('https://www.themoviedb.org/movie/603-the-matrix/watch?locale=ES', $providers['link']);
        self::assertSame([[
            'id' => 8,
            'name' => 'Netflix',
            'logoUrl' => 'https://image.tmdb.org/t/p/w92/pbpMk2JmcoNnQwx5JGpXngfoWtp.jpg',
        ]], $providers['flatrate']);
        self::assertSame(['Apple TV'], array_column($providers['rent'], 'name'));
        self::assertSame(['Apple TV', 'Amazon Video'], array_column($providers['buy'], 'name'));
        self::assertSame([], $providers['free']);
        self::assertSame([], $providers['ads']);
    }

    public function testDetailIsServedFromCache(): void
    {
        $this->client->request('GET', '/api/movies/603');
        $this->client->request('GET', '/api/movies/603');

        self::assertCount(1, $this->tmdb->requestsTo('movie/603'));
        self::assertStringContainsString('max-age=21600', $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testUnknownMovieReturns404Json(): void
    {
        $data = $this->getJson('/api/movies/999999');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertSame(404, $data['status']);
    }

    public function testNonNumericIdDoesNotMatchRoute(): void
    {
        $this->client->request('GET', '/api/movies/abc');

        self::assertResponseStatusCodeSame(404);
        self::assertSame([], $this->tmdb->requests);
    }

    public function testTmdbErrorReturns502AndIsNotCached(): void
    {
        $this->tmdb->override = static fn (): MockResponse => new MockResponse('{"status_code":7,"status_message":"Invalid API key"}', ['http_code' => 401]);
        $this->getJson('/api/movies/603');
        self::assertResponseStatusCodeSame(502);

        $this->tmdb->override = null;
        $this->getJson('/api/movies/603');
        self::assertResponseIsSuccessful();
    }

    public function testTmdbUnreachableReturns502(): void
    {
        $this->tmdb->override = static fn (): MockResponse => new MockResponse([new TransportException('Connection timed out')]);

        $data = $this->getJson('/api/movies/603');

        self::assertResponseStatusCodeSame(502);
        self::assertSame(502, $data['status']);
    }
}
