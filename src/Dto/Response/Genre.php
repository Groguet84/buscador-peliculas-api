<?php

namespace App\Dto\Response;

final readonly class Genre
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }
}
