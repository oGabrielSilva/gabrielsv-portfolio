<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * O cache de páginas existe para não tocar no MySQL da hospedagem. Se o
 * cache em si cair no driver "database", a proteção contra os erros 500 some.
 * O Laravel 11+ lê CACHE_STORE (CACHE_DRIVER foi aposentado).
 */
class CacheConfigTest extends TestCase
{
    private function root(string $path): string
    {
        return dirname(__DIR__, 2).'/'.$path;
    }

    public function test_cache_falls_back_to_file_not_database(): void
    {
        $config = file_get_contents($this->root('config/cache.php'));

        $this->assertStringContainsString("'default' => env('CACHE_STORE', 'file')", $config);
    }

    public function test_session_falls_back_to_file_not_database(): void
    {
        // A sessão abre em toda requisição, inclusive nas servidas do cache.
        $config = file_get_contents($this->root('config/session.php'));

        $this->assertStringContainsString("'driver' => env('SESSION_DRIVER', 'file')", $config);
    }

    public function test_env_example_uses_cache_store_file(): void
    {
        $env = file_get_contents($this->root('.env.example'));

        $this->assertMatchesRegularExpression('/^CACHE_STORE=file$/m', $env);
        $this->assertDoesNotMatchRegularExpression('/^CACHE_DRIVER=/m', $env);
    }
}
