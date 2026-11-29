<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Providers\AppServiceProvider;
use Database\Seeders\LegalPagesSeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SitePagesSeeder::class, LegalPagesSeeder::class]);

        $post = Post::factory()->create(['slug' => 'post-de-teste', 'title' => 'Post de teste']);
        $post->categories()->attach(Category::factory()->create(['slug' => 'php', 'name' => 'PHP']));
        $post->tags()->attach(Tag::factory()->create(['slug' => 'laravel', 'name' => 'Laravel']));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function publicUrls(): array
    {
        $urls = [
            '/', '/blog', '/blog/post-de-teste', '/blog/categoria/php', '/blog/tag/laravel',
            '/sobre', '/uses', '/now', '/contato', '/stats', '/tools', '/tools/cnpj',
            '/legal/privacidade', '/legal/termos', '/legal/cookies',
            '/sitemap.xml', '/sitemap-pages.xml', '/sitemap-posts.xml', '/sitemap-tools.xml',
            '/sitemap-categories.xml', '/sitemap-tags.xml', '/feed.xml',
        ];

        return collect($urls)->mapWithKeys(fn (string $u) => [$u => [$u]])->all();
    }

    #[DataProvider('publicUrls')]
    public function test_public_page_responds_ok(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public function test_every_tool_page_responds_ok(): void
    {
        foreach (AppServiceProvider::TOOLS as $tool) {
            $this->followingRedirects()->get(route($tool['route']))->assertOk();
        }
    }

    public function test_uuid_index_redirects_permanently_to_v4(): void
    {
        $this->get('/tools/uuid')->assertRedirect('/tools/uuid/uuid-v4')->assertStatus(301);
    }

    public function test_unknown_page_returns_404(): void
    {
        $this->get('/nao-existe')->assertNotFound();
    }
}
