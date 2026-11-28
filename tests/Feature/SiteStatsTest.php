<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PageView;
use App\Models\Post;
use App\Utils\SiteStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SiteStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_categories_lists_only_categories_with_published_posts_in_order(): void
    {
        $php = Category::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        $node = Category::factory()->create(['name' => 'Node', 'slug' => 'node']);
        $empty = Category::factory()->create(['name' => 'Vazia', 'slug' => 'vazia']);

        Post::factory()->count(2)->create()->each(fn (Post $p) => $p->categories()->attach($node));
        Post::factory()->create()->categories()->attach($php);
        Post::factory()->draft()->create()->categories()->attach($empty);

        $top = SiteStats::topCategories(5);

        $this->assertSame([
            ['name' => 'Node', 'slug' => 'node', 'posts_count' => 2],
            ['name' => 'PHP', 'slug' => 'php', 'posts_count' => 1],
        ], $top);
    }

    public function test_cached_stats_hold_no_php_objects(): void
    {
        Post::factory()->create();

        SiteStats::quickStats();
        SiteStats::topCategories(5);
        SiteStats::fullStats();

        foreach (['site.stats.quick', 'site.stats.top_categories.5', 'site.stats.full'] as $key) {
            $this->assertNoObjects(Cache::get($key), $key);
        }
    }

    public function test_quick_stats_still_expose_last_post_date_as_carbon(): void
    {
        Post::factory()->create(['published_at' => now()->subDays(3)]);

        $stats = SiteStats::quickStats();

        $this->assertInstanceOf(Carbon::class, $stats['last_post_at']);
        $this->assertSame(3, $stats['last_post_days_ago']);
    }

    public function test_top_posts_count_views_on_blog_urls(): void
    {
        $post = Post::factory()->create(['slug' => 'meu-post', 'title' => 'Meu post']);
        foreach (range(1, 3) as $_) {
            PageView::create(['path' => '/blog/meu-post', 'device' => 'desktop', 'is_bot' => false, 'viewed_at' => now()]);
        }

        $stats = SiteStats::fullStats();

        $this->assertSame([['title' => 'Meu post', 'slug' => 'meu-post', 'views' => 3]], $stats['top_posts']);
    }

    private function assertNoObjects(mixed $value, string $key): void
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $this->assertNoObjects($item, $key);
            }

            return;
        }

        $this->assertFalse(is_object($value), "Cache '{$key}' guarda um objeto: ".get_debug_type($value));
    }
}
