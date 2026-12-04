<?php

namespace App\Tests\Controller;

use App\Tests\Tmdb\MockTmdbTransport;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected MockTmdbTransport $tmdb;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Mismo kernel entre peticiones: así el mock conserva las peticiones anotadas.
        $this->client->disableReboot();
        static::getContainer()->get('cache.tmdb')->clear();
        $this->tmdb = static::getContainer()->get(MockTmdbTransport::class);
    }

    /**
     * @return array<mixed>
     */
    protected function getJson(string $uri, array $server = []): array
    {
        $this->client->request('GET', $uri, server: $server);

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
