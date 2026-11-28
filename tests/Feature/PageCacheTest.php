<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PageCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SitePagesSeeder::class);
        Post::factory()->create(['slug' => 'post-cacheado', 'title' => 'Post cacheado']);
    }

    public function test_second_anonymous_visit_is_served_from_cache_without_page_queries(): void
    {
        $this->get('/blog/post-cacheado')->assertOk()->assertHeader('X-Page-Cache', 'MISS');

        DB::enableQueryLog();
        $response = $this->get('/blog/post-cacheado');
        $queries = collect(DB::getQueryLog())->pluck('query')
            ->reject(fn (string $q) => str_contains($q, 'page_views'));

        $response->assertOk()->assertHeader('X-Page-Cache', 'HIT')->assertSee('Post cacheado');
        $this->assertCount(0, $queries, 'Página em cache não deve consultar o banco: '.$queries->implode(' | '));
    }

    public function test_cached_page_carries_the_current_visitor_csrf_token(): void
    {
        $this->get('/sobre');

        $this->flushSession();
        $response = $this->get('/sobre');
        $token = session()->token();

        $response->assertHeader('X-Page-Cache', 'HIT');
        $this->assertStringContainsString('content="'.$token.'"', $response->getContent());
    }

    public function test_logged_in_users_and_contact_page_are_never_cached(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/sobre');
        $this->get('/sobre')->assertHeader('X-Page-Cache', 'BYPASS');

        auth()->logout();
        $this->get('/contato');
        $this->get('/contato')->assertHeader('X-Page-Cache', 'BYPASS');
    }

    public function test_unknown_query_strings_bypass_the_cache(): void
    {
        $this->get('/blog?foo=1')->assertHeader('X-Page-Cache', 'BYPASS');
        $this->get('/blog?page=1')->assertHeader('X-Page-Cache', 'MISS');
        $this->get('/blog?page=1&utm_source=x')->assertHeader('X-Page-Cache', 'HIT');
    }

    public function test_saving_content_invalidates_the_cache(): void
    {
        $this->get('/blog/post-cacheado');

        Post::where('slug', 'post-cacheado')->first()->update(['title' => 'Titulo novo']);

        $this->get('/blog/post-cacheado')->assertHeader('X-Page-Cache', 'MISS')->assertSee('Titulo novo');
    }

    public function test_a_new_asset_build_invalidates_the_cache(): void
    {
        $manifest = public_path('build/manifest.json');
        $original = filemtime($manifest);
        $this->get('/blog/post-cacheado');

        touch($manifest, $original + 60);
        clearstatcache();

        try {
            $this->get('/blog/post-cacheado')->assertHeader('X-Page-Cache', 'MISS');
        } finally {
            touch($manifest, $original);
        }
    }

    public function test_page_views_are_still_recorded_on_cache_hits(): void
    {
        $this->get('/blog/post-cacheado');
        $this->get('/blog/post-cacheado');

        $this->assertSame(2, PageView::where('path', '/blog/post-cacheado')->count());
    }

    public function test_database_connection_failure_returns_503_with_retry_after(): void
    {
        Route::get('/_test/db-down', function () {
            throw new QueryException('mysql', 'select 1', [], new \PDOException('SQLSTATE[HY000] [2002] Operation not permitted', 2002));
        })->middleware('web');

        $this->get('/_test/db-down')->assertStatus(503)->assertHeader('Retry-After', '60');
    }
}
