<?php

namespace Tests\Feature;

use App\Models\Post;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SitePagesSeeder::class);
    }

    public function test_home_no_longer_mentions_capsulepress_or_the_rota42_inbox(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsStringIgnoringCase('capsulepress', $html);
        $this->assertStringNotContainsString('help@rota42.com', $html);
    }

    public function test_home_contact_button_goes_to_the_contact_page(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('contact'), '#').'"[^>]*>\s*Entrar em contato#', $html);
    }

    public function test_home_article_count_comes_from_the_database(): void
    {
        Post::factory()->count(3)->create();

        $this->get('/')->assertSeeInOrder(['3', 'Artigos'])->assertDontSee('15+');
    }

    public function test_home_keeps_wordpress_and_email_services(): void
    {
        $this->get('/')->assertSee('Soluções WordPress')->assertSee('Email Development');
    }

    public function test_about_page_does_not_promise_a_tracker_free_site(): void
    {
        $html = $this->get('/sobre')->getContent();

        $this->assertStringNotContainsString('sem trackers', $html);
        $this->assertStringContainsString('/legal/cookies', $html);
    }

    public function test_now_page_reflects_current_projects(): void
    {
        $this->get('/now')
            ->assertSee('Caixa-Preta')
            ->assertDontSee('Migrando o blog do WordPress');
    }

    public function test_uses_page_lists_the_current_stacks(): void
    {
        $this->get('/uses')->assertSee('.NET')->assertSee('Rust');
    }
}
