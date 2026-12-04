<?php

namespace App\Dto\Response;

final readonly class WatchProvider
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $logoUrl,
    ) {
    }
}
