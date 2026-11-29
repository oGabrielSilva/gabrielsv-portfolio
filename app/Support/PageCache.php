<?php

namespace App\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Guarda o HTML das páginas públicas num store próprio ("pages", em
 * storage/framework/cache/pages). flush() apaga o store inteiro, então salvar
 * conteúdo no console não deixa arquivos velhos para trás.
 */
class PageCache
{
    public const TOKEN_PLACEHOLDER = '__PAGE_CACHE_CSRF_TOKEN__';

    private const BUILD_KEY = '__build';

    public function __construct(private readonly int $ttlSeconds = 600) {}

    public function get(string $key): ?string
    {
        $this->discardIfNewBuild();
        $html = static::store()->get(sha1($key));

        return is_string($html) ? $html : null;
    }

    public function put(string $key, string $html): void
    {
        $this->discardIfNewBuild();
        static::store()->put(sha1($key), $html, $this->ttlSeconds);
    }

    public static function flush(): void
    {
        static::store()->flush();
    }

    private static function store(): Repository
    {
        return Cache::store('pages');
    }

    /**
     * Um build novo do Vite apaga os assets antigos: o HTML guardado antes
     * dele aponta para arquivos que não existem mais.
     */
    private function discardIfNewBuild(): void
    {
        $build = (string) (@filemtime(public_path('build/manifest.json')) ?: 0);

        if (static::store()->get(self::BUILD_KEY) !== $build) {
            static::flush();
            static::store()->forever(self::BUILD_KEY, $build);
        }
    }
}
