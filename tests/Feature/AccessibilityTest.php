<?php

namespace Tests\Feature;

use App\Models\Post;
use Database\Seeders\LegalPagesSeeder;
use Database\Seeders\SitePagesSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SitePagesSeeder::class, LegalPagesSeeder::class]);
        Post::factory()->create(['slug' => 'post-a11y']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        $tools = ['uuid/uuid-v4', 'lorem', 'percentage', 'image-compressor', 'cpf', 'cnpj', 'base64', 'slugify',
            'json-formatter', 'cron', 'markdown', 'world-clock', 'keyboard-tester', 'password-generator',
            'color-picker', 'text-counter', 'remove-duplicates', 'unit-converter', 'whatsapp-link', 'email-link',
            'ics-generator'];
        $urls = ['/', '/blog', '/blog/post-a11y', '/sobre', '/contato', '/projetos', '/projetos/caixa-preta', '/tools',
            ...array_map(fn (string $t) => "/tools/{$t}", $tools)];

        return collect($urls)->mapWithKeys(fn (string $u) => [$u => [$u]])->all();
    }

    #[DataProvider('pages')]
    public function test_form_controls_and_buttons_have_accessible_names(string $url): void
    {
        $xpath = $this->dom($url);

        foreach ($xpath->query('//input[not(@type="hidden")]|//textarea|//select') as $control) {
            $id = $control->getAttribute('id');
            $labelled = $control->hasAttribute('aria-label')
                || $control->hasAttribute('aria-labelledby')
                || ($id !== '' && $xpath->query("//label[@for='{$id}']")->length > 0)
                || $xpath->query('ancestor::label', $control)->length > 0
                || $control->getAttribute('name') === 'website'; // honeypot, fora da tela e do tab
            $this->assertTrue($labelled, "{$url}: campo sem rótulo: ".$control->ownerDocument->saveHTML($control));
        }

        foreach ($xpath->query('//button') as $button) {
            $named = trim($button->textContent) !== ''
                || $button->hasAttribute('aria-label')
                || $button->hasAttribute('aria-labelledby')
                || $button->hasAttribute('title');
            $this->assertTrue($named, "{$url}: botão sem nome: ".substr($button->ownerDocument->saveHTML($button), 0, 160));
        }
    }

    #[DataProvider('pages')]
    public function test_skip_link_points_to_the_main_content(string $url): void
    {
        $xpath = $this->dom($url);
        $skip = $xpath->query('//a[contains(@class,"skip-link")]')->item(0);

        $this->assertNotNull($skip, "{$url}: sem link para pular ao conteúdo");
        $target = ltrim($skip->getAttribute('href'), '#');
        $this->assertSame(1, $xpath->query("//main[@id='{$target}']")->length, "{$url}: alvo #{$target} não é o <main>");
    }

    #[DataProvider('pages')]
    public function test_no_low_contrast_gray_text(string $url): void
    {
        $html = $this->get($url)->getContent();

        $this->assertDoesNotMatchRegularExpression('/(?<![\w:-])text-(gray|neutral)-(500|600|700)(?![\w-])/', $html, "{$url}: texto cinza com contraste abaixo de 4,5:1");
    }

    #[DataProvider('pages')]
    public function test_headings_do_not_skip_levels(string $url): void
    {
        $xpath = $this->dom($url);
        $previous = 0;

        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            $this->assertLessThanOrEqual($previous + 1, $level, "{$url}: <{$heading->nodeName}> \"".trim($heading->textContent).'" pula nível');
            $previous = $level;
        }
    }

    public function test_home_hero_is_visible_without_javascript_animation(): void
    {
        $xpath = $this->dom('/');
        $h1 = $xpath->query('//h1')->item(0);

        $this->assertSame(0, $xpath->query('ancestor-or-self::*[@data-aos]', $h1)->length, 'O hero não pode depender do AOS para aparecer');
    }

    public function test_motion_respects_reduced_motion_preference(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $js);
    }

    private function dom(string $url): DOMXPath
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$this->get($url)->assertOk()->getContent());
        libxml_clear_errors();

        return new DOMXPath($dom);
    }
}
