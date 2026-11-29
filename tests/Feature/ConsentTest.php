<?php

namespace Tests\Feature;

use Database\Seeders\LegalPagesSeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google_analytics.measurement_id' => 'G-TESTE123',
            'services.google_ads.client_id' => 'ca-pub-1234567890',
        ]);
        $this->seed([SitePagesSeeder::class, LegalPagesSeeder::class]);
    }

    public function test_google_scripts_are_not_loaded_before_consent(): void
    {
        foreach (['/', '/blog', '/tools/json-formatter', '/sobre'] as $url) {
            $html = $this->get($url)->getContent();

            $this->assertStringNotContainsString('src="https://www.googletagmanager.com', $html, $url);
            $this->assertStringNotContainsString('src="https://pagead2.googlesyndication.com', $html, $url);
        }
    }

    public function test_consent_mode_defaults_to_denied(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString("gtag('consent', 'default'", $html);
        foreach (['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage'] as $signal) {
            $this->assertMatchesRegularExpression("/{$signal}: 'denied'/", $html);
        }
    }

    public function test_page_tells_the_script_which_ids_to_load_after_consent(): void
    {
        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('"analytics":"G-TESTE123"', $home);
        $this->assertStringContainsString('"ads":"ca-pub-1234567890"', $home);

        $about = $this->get('/sobre')->getContent();
        $this->assertStringContainsString('"analytics":"G-TESTE123"', $about);
        $this->assertStringNotContainsString('"ads":"ca-pub', $about, 'AdSense só roda na home, blog e ferramentas');
    }

    public function test_banner_offers_accept_and_reject_with_equal_weight_and_links_the_policy(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('id="consent-banner"', $html);
        $this->assertMatchesRegularExpression('#<button[^>]*data-consent="granted"[^>]*class="([^"]*)"#', $html);
        preg_match('#<button[^>]*data-consent="granted"[^>]*class="([^"]*)"#', $html, $accept);
        preg_match('#<button[^>]*data-consent="denied"[^>]*class="([^"]*)"#', $html, $reject);
        $this->assertSame($accept[1], $reject[1], 'Aceitar e Recusar precisam do mesmo destaque');
        $this->assertStringContainsString('href="'.route('legal.show', 'cookies').'"', $html);
    }

    public function test_footer_lets_the_visitor_change_the_choice(): void
    {
        $this->get('/blog')->assertSee('data-consent-open', false)->assertSee('Preferências de cookies');
    }

    public function test_admin_panel_never_gets_consent_or_tracking(): void
    {
        $this->assertStringNotContainsString('G-TESTE123', $this->get('/console/login')->getContent());
    }

    public function test_legal_pages_describe_analytics_and_consent(): void
    {
        $cookies = $this->get('/legal/cookies')->getContent();
        $this->assertStringContainsString('Google Analytics', $cookies);
        $this->assertStringNotContainsString('Por que não exibimos banner', $cookies);

        $privacy = $this->get('/legal/privacidade')->getContent();
        $this->assertStringContainsString('Google Analytics', $privacy);
        $this->assertStringContainsString('consentimento', $privacy);
    }

    public function test_adsense_account_meta_lets_the_crawler_verify_the_site_without_the_script(): void
    {
        foreach (['/', '/sobre'] as $url) {
            $this->assertStringContainsString(
                '<meta name="google-adsense-account" content="ca-pub-1234567890">',
                $this->get($url)->getContent(),
                $url,
            );
        }
    }

    public function test_ads_txt_declares_the_publisher(): void
    {
        $this->get('/ads.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSeeText('google.com, pub-1234567890, DIRECT, f08c47fec0942fa0');
    }

    public function test_ads_txt_is_404_without_a_publisher(): void
    {
        config(['services.google_ads.client_id' => null]);

        $this->get('/ads.txt')->assertNotFound();
    }
}
