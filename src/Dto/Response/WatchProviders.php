<?php

namespace App\Dto\Response;

/**
 * Dónde ver la película en España. Datos de JustWatch vía TMDB:
 * hay que mostrar la atribución a JustWatch y, si se puede, enlazar a $link.
 */
final readonly class WatchProviders
{
    /**
     * @param list<WatchProvider> $flatrate suscripción (Netflix, Prime Video…)
     * @param list<WatchProvider> $free     gratis (RTVE Play…)
     * @param list<WatchProvider> $ads      gratis con anuncios
     * @param list<WatchProvider> $rent     alquiler
     * @param list<WatchProvider> $buy      compra
     */
    public function __construct(
        public string $region,
        public ?string $link,
        public array $flatrate,
        public array $free,
        public array $ads,
        public array $rent,
        public array $buy,
    ) {
    }
}
