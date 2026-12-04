<?php

namespace App\Dto\Response;

final readonly class MovieDetail
{
    /**
     * @param list<Genre>      $genres
     * @param list<CastMember> $cast
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $originalTitle,
        public string $originalLanguage,
        public string $overview,
        public ?string $tagline,
        public ?string $releaseDate,
        public ?int $year,
        public ?int $runtime,
        public float $rating,
        public int $voteCount,
        public ?string $posterUrl,
        public ?string $backdropUrl,
        public array $genres,
        public array $cast,
        public WatchProviders $watchProviders,
    ) {
    }
}
