<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\OgImageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OgImageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/public/og'));
        parent::tearDown();
    }

    public function test_published_post_gets_a_png(): void
    {
        $post = Post::factory()->create(['slug' => 'com-og']);

        $response = $this->get("/og/post/{$post->slug}.png");

        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", file_get_contents($response->baseResponse->getFile()->getPathname()));
    }

    public function test_draft_post_returns_404(): void
    {
        $post = Post::factory()->draft()->create(['slug' => 'rascunho']);

        $this->get("/og/post/{$post->slug}.png")->assertNotFound();
    }

    public function test_renderer_failure_serves_the_default_image_without_leaking_details(): void
    {
        config(['app.debug' => true]);
        $this->app->bind(OgImageRenderer::class, fn () => new class extends OgImageRenderer
        {
            public function render(Post $post, string $path): void
            {
                throw new \RuntimeException('segredo interno do renderer');
            }
        });
        $post = Post::factory()->create(['slug' => 'falha']);

        $response = $this->get("/og/post/{$post->slug}.png");

        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(public_path('og-default.png'), $response->baseResponse->getFile()->getPathname());
    }

    public function test_default_og_image_exists_with_the_right_size(): void
    {
        $this->assertFileExists(public_path('og-default.png'));
        [$width, $height] = getimagesize(public_path('og-default.png'));
        $this->assertSame([1200, 630], [$width, $height]);
    }
}
