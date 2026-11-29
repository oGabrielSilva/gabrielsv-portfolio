<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Tag;
use App\Services\MarkupRenderer;
use Database\Seeders\LegalPagesSeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private const W3C_DATETIME = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(Z|[+-]\d{2}:\d{2})$/';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://eu.gabrielsv.com']);
        $this->seed([SitePagesSeeder::class, LegalPagesSeeder::class]);
    }

    public function test_home_has_person_and_website_json_ld(): void
    {
        $types = $this->jsonLd($this->get('/'));

        $person = $types['Person'] ?? null;
        $this->assertNotNull($person, 'Home sem JSON-LD Person');
        $this->assertContains('https://github.com/oGabrielSilva', $person['sameAs']);
        $this->assertContains('https://www.linkedin.com/in/ogabriel-henrique', $person['sameAs']);
        $this->assertNotEmpty($person['knowsAbout']);

        $this->assertArrayHasKey('WebSite', $types);
        $this->assertArrayNotHasKey('potentialAction', $types['WebSite'], 'SearchAction aponta para uma busca que não existe');
    }

    public function test_tool_pages_describe_themselves_as_web_applications(): void
    {
        $types = $this->jsonLd($this->get('/tools/json-formatter'));

        $this->assertArrayHasKey('WebApplication', $types);
        $this->assertSame('https://eu.gabrielsv.com/tools/json-formatter', $types['WebApplication']['url']);
    }

    public function test_blog_pages_have_website_json_ld(): void
    {
        $this->assertArrayHasKey('WebSite', $this->jsonLd($this->get('/blog')));
    }

    public function test_canonical_always_uses_the_configured_host(): void
    {
        $html = $this->get('http://www.eu.gabrielsv.com/sobre?utm_source=x')->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://eu.gabrielsv.com/sobre">', $html);
    }

    public function test_home_title_is_descriptive(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('<title>Portfolio', $html);
        $this->assertMatchesRegularExpression('#<title>[^<]*full stack[^<]*</title>#i', $html);
    }

    public function test_titles_with_html_entities_are_not_double_escaped(): void
    {
        Post::factory()->create(['slug' => 'email-table', 'title' => 'Por que ainda usamos &lt;table&gt;?']);

        $html = $this->get('/blog/email-table')->getContent();

        $this->assertStringContainsString('<title>Por que ainda usamos &lt;table&gt;?', $html);
        $this->assertStringNotContainsString('&amp;lt;', $html);
    }

    public function test_h1_inside_post_body_is_demoted(): void
    {
        $html = app(MarkupRenderer::class)->render('<h1 id="x">Titulo</h1><p>texto</p>');

        $this->assertSame('<h2 id="x">Titulo</h2><p>texto</p>', $html);
    }

    public function test_thin_tag_pages_are_noindex_and_left_out_of_the_sitemap(): void
    {
        $thin = Tag::factory()->create(['slug' => 'fina']);
        $rich = Tag::factory()->create(['slug' => 'rica']);
        Post::factory()->create()->tags()->attach([$thin->id, $rich->id]);
        Post::factory()->create()->tags()->attach($rich);

        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $this->get('/blog/tag/fina')->getContent());
        $this->assertStringNotContainsString('name="robots"', $this->get('/blog/tag/rica')->getContent());

        $sitemap = $this->get('/sitemap-tags.xml')->getContent();
        $this->assertStringContainsString('/blog/tag/rica', $sitemap);
        $this->assertStringNotContainsString('/blog/tag/fina', $sitemap);
    }

    public function test_sitemaps_list_only_indexable_canonical_urls(): void
    {
        $pages = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringContainsString('<loc>https://eu.gabrielsv.com/contato</loc>', $pages);
        $this->assertStringNotContainsString('brand-guide', $pages);
        $this->assertStringNotContainsString('card-generator', $pages);

        $tools = $this->get('/sitemap-tools.xml')->getContent();
        $this->assertStringContainsString('<loc>https://eu.gabrielsv.com/tools/cnpj</loc>', $tools);
        $this->assertStringContainsString('<loc>https://eu.gabrielsv.com/tools/uuid/uuid-v4</loc>', $tools);
        $this->assertStringNotContainsString('<loc>https://eu.gabrielsv.com/tools/uuid</loc>', $tools);
    }

    public function test_every_sitemap_lastmod_is_w3c_datetime(): void
    {
        Post::factory()->create()->tags()->attach(Tag::factory()->create());

        foreach (['/sitemap.xml', '/sitemap-pages.xml', '/sitemap-posts.xml', '/sitemap-tools.xml', '/sitemap-categories.xml', '/sitemap-tags.xml'] as $url) {
            preg_match_all('#<lastmod>([^<]+)</lastmod>#', $this->get($url)->getContent(), $m);
            foreach ($m[1] as $value) {
                $this->assertMatchesRegularExpression(self::W3C_DATETIME, $value, "{$url}: {$value}");
            }
        }
    }

    public function test_robots_txt_points_to_this_host(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: https://eu.gabrielsv.com/sitemap.xml', $robots);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function jsonLd(TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json">\s*(.*?)\s*</script>#s', $response->getContent(), $m);

        return collect($m[1])
            ->map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR))
            ->keyBy('@type')
            ->all();
    }
}
