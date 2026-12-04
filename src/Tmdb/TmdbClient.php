<?php

namespace App\Tmdb;

use App\Tmdb\Exception\TmdbNotFoundException;
use App\Tmdb\Exception\TmdbUnavailableException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Hace las llamadas GET a TMDB y guarda en caché las respuestas.
 * La URL base, el token y language=es-ES vienen del cliente "tmdb.client" (framework.yaml).
 */
final readonly class TmdbClient
{
    public function __construct(
        #[Target('tmdb.client')]
        private HttpClientInterface $httpClient,
        #[Target('cache.tmdb')]
        private CacheInterface $cache,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, scalar> $query
     *
     * @return array<string, mixed> JSON de TMDB decodificado
     *
     * @throws TmdbNotFoundException    si TMDB responde 404
     * @throws TmdbUnavailableException para cualquier otro fallo (red, 401, 5xx, JSON no válido)
     */
    public function get(string $path, array $query, int $ttl): array
    {
        ksort($query);
        $key = 'tmdb_'.hash('xxh128', $path.'?'.http_build_query($query));

        // Las excepciones lanzadas dentro del callback no se guardan: un fallo no se cachea.
        return $this->cache->get($key, function (ItemInterface $item) use ($path, $query, $ttl): array {
            $item->expiresAfter($ttl);

            return $this->request($path, $query);
        });
    }

    /**
     * @param array<string, scalar> $query
     *
     * @return array<string, mixed>
     */
    private function request(string $path, array $query): array
    {
        try {
            $response = $this->httpClient->request('GET', ltrim($path, '/'), ['query' => $query]);

            if (404 === $response->getStatusCode()) {
                throw new TmdbNotFoundException($path);
            }

            return $response->toArray();
        } catch (HttpClientException $e) {
            $this->logger->error('Error llamando a TMDB {path}: {message}', ['path' => $path, 'message' => $e->getMessage()]);

            throw new TmdbUnavailableException($path, $e);
        }
    }
}
