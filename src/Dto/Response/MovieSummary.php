<?php

namespace App\Dto\Response;

final readonly class MovieSummary
{
    /**
     * @param list<Genre> $genres
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $originalTitle,
        public string $originalLanguage,
        public string $overview,
        public ?string $releaseDate,
        public ?int $year,
        public float $rating,
        public int $voteCount,
        public ?string $posterUrl,
        public array $genres,
    ) {
    }
}
