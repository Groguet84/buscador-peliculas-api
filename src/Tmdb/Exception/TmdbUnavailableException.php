<?php

namespace App\Tmdb\Exception;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * TMDB no responde, responde con error o rechaza el token: devolvemos 502 Bad Gateway.
 */
final class TmdbUnavailableException extends HttpException
{
    public function __construct(string $path, ?\Throwable $previous = null)
    {
        parent::__construct(Response::HTTP_BAD_GATEWAY, \sprintf('No se ha podido obtener "%s" de TMDB.', $path), $previous);
    }
}
