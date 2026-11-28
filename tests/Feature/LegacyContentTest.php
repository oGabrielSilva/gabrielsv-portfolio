<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Support\LegacyLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_broken_links_found_in_posts_are_rewritten(): void
    {
        $html = '<a href="/blog/stateless-vs-stateful-autenticacao">a</a>'
            .'<a href="https://www.claudeusercontent.com/blog/observabilidade-node-nestjs">b</a>'
            .'<a href="https://gabrielsv.com/clean-code-na-pratica-o-que-realmente-faz-diferenca-no-dia-a-dia/">c</a>'
            .'<a href="https://gabrielsv.com/typescript-basico-para-comecar/#secao">d</a>'
            .'<a href="https://gabrielsv.com/c/desenvolvimento/web/back-end/">e</a>'
            .'<a href="https://gabrielsv.com/c/desenvolvimento/">f</a>'
            .'<a href="https://github.com/oGabrielSilva">g</a>';

        $this->assertSame(
            '<a href="/blog/stateless-vs-stateful-qual-a-melhor-arquitetura-de-autenticacao-para-o-seu-backend">a</a>'
            .'<a href="/blog/observabilidade-node-nestjs-logs-metricas-traces">b</a>'
            .'<a href="/blog/clean-code-na-pratica-o-que-realmente-faz-diferenca-no-dia-a-dia">c</a>'
            .'<a href="/blog/typescript-basico-para-comecar#secao">d</a>'
            .'<a href="/blog/categoria/back-end">e</a>'
            .'<a href="/blog/categoria/desenvolvimento">f</a>'
            .'<a href="https://github.com/oGabrielSilva">g</a>',
            LegacyLinks::rewrite($html),
        );
    }

    public function test_old_wordpress_urls_redirect_permanently(): void
    {
        Post::factory()->create(['slug' => 'por-que-o-php-nao-morreu']);
        Category::factory()->create(['slug' => 'back-end']);

        $this->get('/por-que-o-php-nao-morreu')->assertRedirect('/blog/por-que-o-php-nao-morreu')->assertStatus(301);
        $this->get('/c/desenvolvimento/web/back-end')->assertRedirect('/blog/categoria/back-end')->assertStatus(301);
        $this->get('/nao-existe-nada')->assertNotFound();
    }

    public function test_merged_tag_slugs_redirect_to_the_kept_tag(): void
    {
        $this->get('/blog/tag/node-js')->assertRedirect('/blog/tag/nodejs')->assertStatus(301);
        $this->get('/blog/tag/nest-js')->assertRedirect('/blog/tag/nestjs')->assertStatus(301);
        $this->get('/blog/tag/api-rest')->assertRedirect('/blog/tag/rest-api')->assertStatus(301);
    }

    public function test_tag_merge_moves_posts_and_removes_duplicates(): void
    {
        $node = Tag::factory()->create(['slug' => 'node', 'name' => 'Node']);
        $nodeJs = Tag::factory()->create(['slug' => 'node-js', 'name' => 'Node.js']);
        $nodejs = Tag::factory()->create(['slug' => 'nodejs', 'name' => 'Node.js']);
        $a = Post::factory()->create();
        $b = Post::factory()->create();
        $a->tags()->attach([$node->id, $nodejs->id]);
        $b->tags()->attach($nodeJs->id);

        LegacyLinks::mergeTags();

        $this->assertSame(['nodejs'], Tag::whereIn('slug', ['node', 'node-js', 'nodejs'])->pluck('slug')->all());
        $this->assertSame(['nodejs'], $a->fresh()->tags->pluck('slug')->all());
        $this->assertSame(['nodejs'], $b->fresh()->tags->pluck('slug')->all());
    }
}
