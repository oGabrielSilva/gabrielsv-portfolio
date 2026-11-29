<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LegalPage;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\Tag;
use App\Providers\AppServiceProvider;
use App\Support\CanonicalUrl;
use App\Support\Projects;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $now = now()->toAtomString();
        $sitemaps = [
            ['loc' => CanonicalUrl::for('/sitemap-pages.xml'), 'lastmod' => $now],
            ['loc' => CanonicalUrl::for('/sitemap-posts.xml'), 'lastmod' => $this->w3c(Post::published()->max('updated_at')) ?? $now],
            ['loc' => CanonicalUrl::for('/sitemap-tools.xml'), 'lastmod' => $now],
            ['loc' => CanonicalUrl::for('/sitemap-categories.xml'), 'lastmod' => $this->w3c(Category::query()->max('updated_at')) ?? $now],
            ['loc' => CanonicalUrl::for('/sitemap-tags.xml'), 'lastmod' => $this->w3c(Tag::query()->max('updated_at')) ?? $now],
        ];

        return response(view('sitemap-index', ['sitemaps' => $sitemaps])->render(), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    public function pages(): Response
    {
        $now = now()->toAtomString();
        $urls = collect([
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('blog.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('tools.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $this->sitePageLastmod('sobre')],
            ['loc' => route('uses'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $this->sitePageLastmod('uses')],
            ['loc' => route('now'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $this->sitePageLastmod('now')],
            ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'yearly', 'lastmod' => $this->sitePageLastmod('contato')],
            ['loc' => route('stats'), 'priority' => '0.4', 'changefreq' => 'daily', 'lastmod' => $now],
        ]);
        // brand-guide e card-generator ficam de fora: são noindex.

        // Projetos: lastmod = última edição de config/projects.php.
        $projectsLastmod = Carbon::createFromTimestamp(filemtime(config_path('projects.php')))->toAtomString();
        $urls->push(['loc' => route('projects.index'), 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $projectsLastmod]);
        foreach (Projects::all() as $project) {
            $urls->push(['loc' => route('projects.show', $project['slug']), 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $projectsLastmod]);
        }

        foreach (LegalPage::all() as $page) {
            $urls->push([
                'loc' => route('legal.show', $page),
                'priority' => '0.3',
                'changefreq' => 'yearly',
                'lastmod' => $page->updated_at?->toAtomString() ?? $now,
            ]);
        }

        return $this->xml($urls);
    }

    public function posts(): Response
    {
        $urls = Post::published()
            ->orderByDesc('published_at')
            ->get(['slug', 'updated_at'])
            ->map(fn ($p) => [
                'loc' => route('blog.show', $p),
                'priority' => '0.8',
                'changefreq' => 'monthly',
                'lastmod' => $p->updated_at?->toAtomString(),
            ]);

        return $this->xml($urls);
    }

    public function tools(): Response
    {
        $now = now()->toAtomString();
        // URLs canônicas: /tools/uuid redireciona para /tools/uuid/uuid-v4, e
        // CPF e CNPJ são duas páginas.
        $locs = collect(AppServiceProvider::TOOLS)
            ->map(fn ($tool) => $tool['route'] === 'tools.uuid'
                ? route('tools.uuid.type', ['type' => 'uuid-v4'])
                : route($tool['route']))
            ->push(route('tools.cnpj'))
            ->unique();

        $urls = $locs->map(fn (string $loc) => [
            'loc' => $loc,
            'priority' => '0.8',
            'changefreq' => 'monthly',
            'lastmod' => $now,
        ])->values();

        return $this->xml($urls);
    }

    public function categories(): Response
    {
        $urls = Category::query()
            ->whereHas('posts', fn ($q) => $q->published())
            ->get(['slug', 'updated_at'])
            ->map(fn ($c) => [
                'loc' => route('blog.category', $c),
                'priority' => '0.6',
                'changefreq' => 'weekly',
                'lastmod' => $c->updated_at?->toAtomString(),
            ]);

        return $this->xml($urls);
    }

    public function tags(): Response
    {
        $urls = Tag::query()
            ->whereHas('posts', fn ($q) => $q->published(), '>=', Tag::MIN_POSTS_TO_INDEX)
            ->get(['slug', 'updated_at'])
            ->map(fn ($t) => [
                'loc' => route('blog.tag', $t),
                'priority' => '0.5',
                'changefreq' => 'weekly',
                'lastmod' => $t->updated_at?->toAtomString(),
            ]);

        return $this->xml($urls);
    }

    private function sitePageLastmod(string $slug): string
    {
        return $this->w3c(SitePage::where('slug', $slug)->value('updated_at')) ?? now()->toAtomString();
    }

    /**
     * Datas vindas de max()/value() chegam como string do banco.
     */
    private function w3c(mixed $value): ?string
    {
        return $value ? Carbon::parse($value)->toAtomString() : null;
    }

    private function xml($urls): Response
    {
        $urls = collect($urls)->map(fn (array $u) => ['loc' => CanonicalUrl::for($u['loc'])] + $u);

        return response(
            view('sitemap', ['urls' => $urls, 'lastmod' => now()->toAtomString()])->render(),
            200,
            ['Content-Type' => 'application/xml; charset=utf-8'],
        );
    }
}
