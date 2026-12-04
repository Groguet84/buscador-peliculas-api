<?php

namespace App\Dto\Response;

final readonly class CastMember
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $character,
        public ?string $profileUrl,
    ) {
    }
}
