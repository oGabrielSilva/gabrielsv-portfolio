<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Projects;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function projectLinks(): array
    {
        return [
            'caixa-preta' => ['caixa-preta', ['https://github.com/oGabrielSilva/caixa-preta-pc-monitor', 'https://ogabrielsilva.github.io/caixa-preta-pc-monitor/']],
            'inspectre' => ['inspectre', ['https://github.com/oGabrielSilva/inspectre', 'https://github.com/oGabrielSilva/inspectre/releases']],
            'decifra-js' => ['decifra-js', ['https://github.com/oGabrielSilva/decifra.js', 'https://www.npmjs.com/package/decifra.js']],
            'vereda-cli' => ['vereda-cli', ['https://github.com/oGabrielSilva/vereda-cli', 'https://www.npmjs.com/package/vereda-cli']],
            'rota42' => ['rota42', ['https://rota42.com']],
        ];
    }

    public function test_index_lists_the_five_projects(): void
    {
        $response = $this->get('/projetos')->assertOk();

        foreach (['Caixa-Preta', 'Inspectre', 'decifra.js', 'vereda-cli', 'Rota42'] as $name) {
            $response->assertSee($name);
        }
        foreach (array_keys(self::projectLinks()) as $slug) {
            $response->assertSee('href="'.route('projects.show', $slug).'"', false);
        }
    }

    /**
     * @param  list<string>  $links
     */
    #[DataProvider('projectLinks')]
    public function test_project_page_links_to_its_repository_and_distribution(string $slug, array $links): void
    {
        $response = $this->get("/projetos/{$slug}")->assertOk();

        foreach ($links as $link) {
            $response->assertSee('href="'.$link.'"', false);
        }
    }

    public function test_private_rota42_repository_is_not_linked(): void
    {
        $this->get('/projetos/rota42')->assertDontSee('github.com/oGabrielSilva/rota42');
    }

    public function test_unknown_project_is_404(): void
    {
        $this->get('/projetos/nao-existe')->assertNotFound();
    }

    public function test_project_pages_have_software_json_ld(): void
    {
        $this->assertStringContainsString('"@type":"SoftwareApplication"', $this->get('/projetos/caixa-preta')->getContent());
        $this->assertStringContainsString('"@type":"SoftwareSourceCode"', $this->get('/projetos/decifra-js')->getContent());
        $this->assertStringContainsString('"codeRepository":"https://github.com/oGabrielSilva/decifra.js"', $this->get('/projetos/decifra-js')->getContent());
    }

    public function test_related_blog_post_is_listed(): void
    {
        Post::factory()->create(['slug' => 'vereda-cli-interativa-tipada-node', 'title' => 'vereda-cli: CLI interativa']);

        $this->get('/projetos/vereda-cli')->assertSee('href="'.route('blog.show', 'vereda-cli-interativa-tipada-node').'"', false);
    }

    public function test_navigation_and_home_point_to_projects(): void
    {
        $this->seed(SitePagesSeeder::class);

        $this->get('/')->assertSee('href="'.route('projects.index').'"', false)->assertSee('Caixa-Preta');
        $this->get('/blog')->assertSee('href="'.route('projects.index').'"', false);
        $this->get('/tools')->assertSee('href="'.route('projects.index').'"', false);
    }

    public function test_sitemap_lists_projects(): void
    {
        $sitemap = $this->get('/sitemap-pages.xml')->getContent();

        foreach (array_merge(['projects.index'], array_map(fn ($s) => $s, array_keys(self::projectLinks()))) as $item) {
            $url = $item === 'projects.index' ? '/projetos' : "/projetos/{$item}";
            $this->assertStringContainsString($url.'</loc>', $sitemap);
        }
    }

    public function test_every_project_in_config_is_complete(): void
    {
        foreach (Projects::all() as $project) {
            foreach (['slug', 'name', 'tagline', 'description', 'highlights', 'stack', 'status', 'kind', 'links'] as $field) {
                $this->assertNotEmpty($project[$field] ?? null, "{$project['slug']}: falta {$field}");
            }
        }
    }
}
