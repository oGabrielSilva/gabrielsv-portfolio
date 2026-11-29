<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use PDOException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Reconhece falhas de conexão com o MySQL e responde 503 + Retry-After.
 */
class DatabaseUnavailable
{
    /**
     * 2002: não conecta (socket/TCP), 2006: server gone away,
     * 1040: too many connections, 1203: max_user_connections.
     */
    private const CONNECTION_ERRORS = [2002, 2006, 1040, 1203];

    public const RETRY_AFTER_SECONDS = 60;

    public static function matches(Throwable $e): bool
    {
        if (! $e instanceof QueryException && ! $e instanceof PDOException) {
            return false;
        }

        $previous = $e instanceof QueryException ? ($e->getPrevious() ?? $e) : $e;
        $code = (int) ($previous->errorInfo[1] ?? $previous->getCode());

        if (in_array($code, self::CONNECTION_ERRORS, true)) {
            return true;
        }

        return (bool) preg_match('/\[(2002|2006|1040|1203)\]/', $previous->getMessage());
    }

    public static function response(): Response
    {
        return response()->view('errors.503-database', [], 503, [
            'Retry-After' => (string) self::RETRY_AFTER_SECONDS,
            'Cache-Control' => 'no-store',
        ]);
    }
}
