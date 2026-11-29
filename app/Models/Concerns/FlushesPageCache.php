<?php

namespace App\Models\Concerns;

use App\Support\PageCache;

/**
 * Qualquer alteração feita no console descarta o cache de páginas públicas.
 */
trait FlushesPageCache
{
    public static function bootFlushesPageCache(): void
    {
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }
}
