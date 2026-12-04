<?php

namespace App\Tests\Tmdb;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Sustituye a TMDB en el entorno de test (framework.http_client.mock_response_factory).
 * Responde con los JSON de tests/Fixtures/tmdb y anota cada petición para poder comprobarla.
 */
final class MockTmdbTransport
{
    /** @var list<array{method: string, url: string, path: string, query: array<string, string>, headers: list<string>}> */
    public array $requests = [];

    /** Si se define, se usa en lugar de los fixtures (para simular errores). */
    public ?\Closure $override = null;

    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        $parts = parse_url($url);
        // parse_str() cambiaría "vote_average.gte" por "vote_average_gte"
        $query = [];
        foreach (array_filter(explode('&', $parts['query'] ?? '')) as $pair) {
            [$name, $value] = explode('=', $pair, 2) + [1 => ''];
            $query[urldecode($name)] = urldecode($value);
        }
        $path = preg_replace('#^/3/#', '', $parts['path'] ?? '');

        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'path' => $path,
            'query' => $query,
            'headers' => $options['headers'] ?? [],
        ];

        if (null !== $this->override) {
            return ($this->override)($path, $query);
        }

        $fixture = match (true) {
            'genre/movie/list' === $path => 'genres',
            'discover/movie' === $path => 'discover',
            'search/movie' === $path => 'search',
            'movie/603' === $path => 'movie_603',
            default => null,
        };

        if (null === $fixture) {
            return new MockResponse(
                '{"success":false,"status_code":34,"status_message":"The resource you requested could not be found."}',
                ['http_code' => 404],
            );
        }

        return new MockResponse(
            file_get_contents(__DIR__.'/../Fixtures/tmdb/'.$fixture.'.json'),
            ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
        );
    }

    /**
     * @return list<array{method: string, url: string, path: string, query: array<string, string>, headers: list<string>}>
     */
    public function requestsTo(string $path): array
    {
        return array_values(array_filter($this->requests, static fn (array $r): bool => $r['path'] === $path));
    }
}
