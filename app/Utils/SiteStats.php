<?php

namespace App\Utils;

use App\Models\Category;
use App\Models\PageView;
use App\Models\Post;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Métricas do site. O cache guarda só arrays e escalares
 * (cache.serializable_classes = false no Laravel 13).
 */
class SiteStats
{
    /**
     * Métricas rápidas usadas no footer/strip "alive".
     *
     * @return array{posts_total: int, tools_total: int, last_post_at: ?Carbon, last_post_days_ago: ?int, last_post_slug: ?string}
     */
    public static function quickStats(): array
    {
        $stats = Cache::remember('site.stats.quick', now()->addHour(), function (): array {
            $lastPost = Post::published()->orderByDesc('published_at')->first(['slug', 'published_at']);

            return [
                'posts_total' => Post::published()->count(),
                'tools_total' => count(AppServiceProvider::TOOLS),
                'last_post_at' => $lastPost?->published_at?->toIso8601String(),
                'last_post_slug' => $lastPost?->slug,
            ];
        });

        return static::hydrateLastPost($stats);
    }

    /**
     * Top N categorias com posts publicados (cache 6h).
     *
     * @return list<array{name: string, slug: string, posts_count: int}>
     */
    public static function topCategories(int $limit = 5): array
    {
        return Cache::remember('site.stats.top_categories.'.$limit, now()->addHours(6), function () use ($limit): array {
            $published = fn ($q) => $q->published();

            return Category::query()
                ->whereHas('posts', $published)
                ->withCount(['posts' => $published])
                ->orderByDesc('posts_count')
                ->orderBy('name')
                ->limit($limit)
                ->get()
                ->map(fn (Category $c): array => [
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'posts_count' => (int) $c->posts_count,
                ])
                ->all();
        });
    }

    /**
     * Estatísticas completas para /stats.
     */
    public static function fullStats(): array
    {
        $stats = Cache::remember('site.stats.full', now()->addHour(), function (): array {
            $lastPost = Post::published()->orderByDesc('published_at')->first(['slug', 'published_at']);
            $totalReadingMinutes = (int) Post::published()->sum('reading_time');

            return [
                'posts_total' => Post::published()->count(),
                'tools_total' => count(AppServiceProvider::TOOLS),
                'last_post_at' => $lastPost?->published_at?->toIso8601String(),
                'last_post_slug' => $lastPost?->slug,
                'posts_this_year' => Post::published()->whereYear('published_at', now()->year)->count(),
                'reading_minutes_total' => $totalReadingMinutes,
                'estimated_words' => $totalReadingMinutes * 200,
                'visits_this_month' => PageView::query()
                    ->where('viewed_at', '>=', now()->startOfMonth())
                    ->where('is_bot', false)
                    ->count(),
                'top_posts' => static::topPosts(),
                'last_deploy_commit' => substr((string) config('app.commit', ''), 0, 7),
            ];
        });

        return static::hydrateLastPost($stats);
    }

    /**
     * Posts mais vistos nos últimos 30 dias (URLs /blog/{slug}).
     *
     * @return list<array{title: string, slug: string, views: int}>
     */
    private static function topPosts(): array
    {
        $rows = PageView::query()
            ->where('viewed_at', '>=', now()->subDays(30))
            ->where('is_bot', false)
            ->where('path', 'like', '/blog/%')
            ->selectRaw('path, COUNT(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(20)
            ->get();

        $slugs = $rows->map(fn ($row) => substr($row->path, strlen('/blog/')))->all();
        $titles = Post::published()->whereIn('slug', $slugs)->pluck('title', 'slug');

        return $rows
            ->map(function ($row) use ($titles): ?array {
                $slug = substr($row->path, strlen('/blog/'));

                return isset($titles[$slug])
                    ? ['title' => $titles[$slug], 'slug' => $slug, 'views' => (int) $row->views]
                    : null;
            })
            ->filter()
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * Converte a data ISO guardada no cache de volta para Carbon.
     */
    private static function hydrateLastPost(array $stats): array
    {
        $lastPostAt = $stats['last_post_at'] ? Carbon::parse($stats['last_post_at']) : null;

        $stats['last_post_at'] = $lastPostAt;
        $stats['last_post_days_ago'] = $lastPostAt ? (int) $lastPostAt->diffInDays(now()) : null;

        return $stats;
    }
}
