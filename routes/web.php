<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\OgImageController;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\WorldClockController;
use App\Models\Category;
use App\Models\Post;
use App\Models\SitePage;
use App\Support\LegacyLinks;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('index');

// ads.txt do AdSense, gerado a partir de GOOGLE_ADS_CLIENT_ID (ca-pub-… → pub-…).
Route::get('/ads.txt', function () {
    $client = (string) config('services.google_ads.client_id');
    abort_unless(str_starts_with($client, 'ca-pub-'), 404);

    return response('google.com, '.substr($client, 3).", DIRECT, f08c47fec0942fa0\n", 200, [
        'Content-Type' => 'text/plain; charset=utf-8',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('ads-txt');

// Projetos (dados em config/projects.php)
Route::get('/projetos', [ProjectsController::class, 'index'])->name('projects.index');
Route::get('/projetos/{slug}', [ProjectsController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('projects.show');

Route::view('/card-generator', 'card-generator')->name('card-generator');
Route::view('/brand-guide', 'brand-guide')->name('brand-guide');
// RSS/Atom/JSON feeds (registrado pelo spatie/laravel-feed)
Route::feeds();

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-posts.xml', [SitemapController::class, 'posts'])->name('sitemap.posts');
Route::get('/sitemap-tools.xml', [SitemapController::class, 'tools'])->name('sitemap.tools');
Route::get('/sitemap-categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-tags.xml', [SitemapController::class, 'tags'])->name('sitemap.tags');

// Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/buscar', [BlogController::class, 'search'])
    ->name('blog.search')
    ->middleware('throttle:60,1');
Route::get('/blog/categoria/{category:slug}', [BlogController::class, 'byCategory'])->name('blog.category');
// Tags fundidas (App\Support\LegacyLinks::TAG_ALIASES) → 301 para a tag mantida.
Route::get('/blog/tag/{alias}', fn (string $alias) => redirect()->route('blog.tag', LegacyLinks::TAG_ALIASES[$alias], 301))
    ->whereIn('alias', array_keys(LegacyLinks::TAG_ALIASES));
Route::get('/blog/tag/{tag:slug}', [BlogController::class, 'byTag'])->name('blog.tag');
Route::get('/blog/serie/{slug}', [BlogController::class, 'bySeries'])->name('blog.series');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])
    ->where('post', '^(?!categoria|tag|serie|buscar).+')
    ->name('blog.show');

// Compat: URLs antigas /b/{slug} → 301 para /blog/{slug}
Route::get('/b/{slug}', fn (string $slug) => redirect()->route('blog.show', $slug, 301));

// OG image dinâmica
Route::get('/og/post/{post:slug}.png', [OgImageController::class, 'post'])->name('og.post');

// Páginas-mosaico editáveis no console (SitePage)
Route::get('/uses', fn () => app(SitePageController::class)->show(
    SitePage::where('slug', 'uses')->firstOrFail()
))->name('uses');
Route::get('/now', fn () => app(SitePageController::class)->show(
    SitePage::where('slug', 'now')->firstOrFail()
))->name('now');
Route::get('/sobre', fn () => app(SitePageController::class)->show(
    SitePage::where('slug', 'sobre')->firstOrFail()
))->name('about');
Route::get('/contato', fn () => app(SitePageController::class)->show(
    SitePage::where('slug', 'contato')->firstOrFail()
))->name('contact');
Route::post('/contato', [ContactController::class, 'store'])
    ->middleware('throttle:5,60')
    ->name('contact.store');
Route::get('/stats', [StatsController::class, 'index'])->name('stats');

// Páginas legais
Route::get('/legal/{page:slug}', [LegalController::class, 'show'])->name('legal.show');

// Tools routes
Route::prefix('tools')->name('tools.')->group(function () {
    Route::get('/', [ToolsController::class, 'index'])->name('index');

    // UUID Generator - URLs amigáveis para SEO
    Route::get('/uuid', [ToolsController::class, 'uuid'])->name('uuid');
    Route::get('/uuid/{type}', [ToolsController::class, 'uuidByType'])->name('uuid.type');
    Route::post('/uuid/generate', [ToolsController::class, 'generateUuid'])
        ->name('uuid.generate')
        ->middleware('throttle:60,1');

    // Lorem Ipsum Generator
    Route::get('/lorem', [ToolsController::class, 'lorem'])->name('lorem');
    Route::post('/lorem/generate', [ToolsController::class, 'generateLorem'])
        ->name('lorem.generate')
        ->middleware('throttle:60,1');

    Route::get('/percentage', [ToolsController::class, 'percentage'])->name('percentage');
    Route::get('/image-compressor', [ToolsController::class, 'imageCompressor'])->name('image-compressor');

    // CPF/CNPJ Generator - URLs amigáveis para SEO
    Route::get('/cpf-cnpj', fn () => redirect()->route('tools.cpf'))->name('cpf-cnpj');
    Route::get('/cpf', [ToolsController::class, 'cpfCnpj'])->name('cpf')->defaults('type', 'cpf');
    Route::get('/cnpj', [ToolsController::class, 'cpfCnpj'])->name('cnpj')->defaults('type', 'cnpj');

    // Base64 Encoder/Decoder
    Route::get('/base64', [ToolsController::class, 'base64'])->name('base64');

    // Slugify
    Route::get('/slugify', [ToolsController::class, 'slugify'])->name('slugify');

    // JSON Formatter
    Route::get('/json-formatter', [ToolsController::class, 'jsonFormatter'])->name('json-formatter');

    // Cron Explainer
    Route::get('/cron', [ToolsController::class, 'cron'])->name('cron');

    // Markdown Preview
    Route::get('/markdown', [ToolsController::class, 'markdown'])->name('markdown');

    // Horário Mundial
    Route::get('/world-clock', [ToolsController::class, 'worldClock'])->name('world-clock');
    Route::get('/world-clock/search', [WorldClockController::class, 'search'])
        ->name('world-clock.search')
        ->middleware('throttle:30,1');

    // Testador de Teclado
    Route::get('/keyboard-tester', [ToolsController::class, 'keyboardTester'])->name('keyboard-tester');

    // Gerador de Senhas
    Route::get('/password-generator', [ToolsController::class, 'passwordGenerator'])->name('password-generator');

    // Seletor de Cores
    Route::get('/color-picker', [ToolsController::class, 'colorPicker'])->name('color-picker');

    // Quick wins
    Route::get('/text-counter', [ToolsController::class, 'textCounter'])->name('text-counter');
    Route::get('/remove-duplicates', [ToolsController::class, 'removeDuplicates'])->name('remove-duplicates');
    Route::get('/unit-converter', [ToolsController::class, 'unitConverter'])->name('unit-converter');
    Route::get('/whatsapp-link', [ToolsController::class, 'whatsappLink'])->name('whatsapp-link');
    Route::get('/email-link', [ToolsController::class, 'emailLink'])->name('email-link');
    Route::get('/ics-generator', [ToolsController::class, 'icsGenerator'])->name('ics-generator');
});

// URLs do WordPress antigo (gabrielsv.com/{slug}/ e /c/.../{categoria}/), que o
// domínio raiz redireciona para cá: 301 para o post ou a categoria atual.
Route::fallback(function (string $fallbackPlaceholder) {
    $segments = explode('/', trim($fallbackPlaceholder, '/'));

    if ($segments[0] === 'c' && count($segments) > 1) {
        $category = Category::where('slug', end($segments))->first();
        abort_if($category === null, 404);

        return redirect()->route('blog.category', $category, 301);
    }

    if (count($segments) === 1) {
        $post = Post::published()->where('slug', $segments[0])->first();
        abort_if($post === null, 404);

        return redirect()->route('blog.show', $post, 301);
    }

    abort(404);
});
