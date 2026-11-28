<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Guarda o HTML das páginas públicas. A invalidação troca a "versão" que
 * entra em todas as chaves, então salvar qualquer conteúdo no console
 * descarta o cache inteiro de uma vez (sem varrer arquivos).
 */
class PageCache
{
    public const TOKEN_PLACEHOLDER = '__PAGE_CACHE_CSRF_TOKEN__';

    private const VERSION_KEY = 'page-cache:version';

    public function __construct(private readonly int $ttlSeconds = 600) {}

    public function get(string $key): ?string
    {
        $html = Cache::get($this->versioned($key));

        return is_string($html) ? $html : null;
    }

    public function put(string $key, string $html): void
    {
        Cache::put($this->versioned($key), $html, $this->ttlSeconds);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 0) + 1);
    }

    /**
     * A chave muda quando o conteúdo é salvo (versão) ou quando sai um build
     * novo do Vite (mtime do manifest): HTML antigo aponta para assets com
     * hash que o deploy já apagou.
     */
    private function versioned(string $key): string
    {
        $build = @filemtime(public_path('build/manifest.json')) ?: 0;

        return 'page-cache:'.(int) Cache::get(self::VERSION_KEY, 0).':'.$build.':'.sha1($key);
    }
}
