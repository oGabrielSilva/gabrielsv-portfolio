<?php

namespace Tests\Feature;

use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers_on_miss_and_hit(): void
    {
        $this->seed(SitePagesSeeder::class);

        foreach (['MISS', 'HIT'] as $state) {
            $response = $this->get('/sobre')->assertHeader('X-Page-Cache', $state);

            $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));

            $csp = $response->headers->get('Content-Security-Policy');
            foreach (["frame-ancestors 'self'", "base-uri 'self'", "object-src 'none'", "form-action 'self'", 'upgrade-insecure-requests'] as $directive) {
                $this->assertStringContainsString($directive, $csp);
            }
        }
    }

    public function test_admin_login_also_gets_the_headers(): void
    {
        $this->get('/console/login')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
