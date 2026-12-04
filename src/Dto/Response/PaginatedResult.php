<?php

namespace App\Dto\Response;

final readonly class PaginatedResult
{
    /**
     * @param list<MovieSummary> $results
     */
    public function __construct(
        public int $page,
        public int $totalPages,
        public int $totalResults,
        public array $results,
    ) {
    }
}
