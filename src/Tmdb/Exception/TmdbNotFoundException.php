<?php

namespace App\Tmdb\Exception;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class TmdbNotFoundException extends NotFoundHttpException
{
    public function __construct(string $path, ?\Throwable $previous = null)
    {
        parent::__construct(\sprintf('TMDB no tiene el recurso "%s".', $path), $previous);
    }
}
