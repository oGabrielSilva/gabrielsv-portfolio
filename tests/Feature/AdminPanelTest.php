<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/console/login')->assertOk();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/console')->assertRedirect('/console/login');
    }

    public function test_admin_can_open_the_panel_in_production(): void
    {
        config(['app.env' => 'production']);
        $admin = User::factory()->create();
        $post = Post::factory()->create();

        foreach (['/console', '/console/posts', '/console/posts/create', "/console/posts/{$post->slug}/edit", '/console/categories', '/console/tags', '/console/site-pages', '/console/legal-pages', '/console/contact-messages', '/console/users'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
