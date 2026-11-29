<?php

namespace App\Support;

/**
 * URL canônica: sempre no host do APP_URL (nunca www.eu, http ou
 * /index.php) e sem query string.
 */
class CanonicalUrl
{
    public static function for(string $url): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $path = (string) parse_url($url, PHP_URL_PATH);
        $path = preg_replace('#^/index\.php(?=/|$)#', '', $path);
        $path = rtrim($path, '/');

        return $base.$path;
    }

    public static function current(): string
    {
        return static::for(request()->url());
    }
}
