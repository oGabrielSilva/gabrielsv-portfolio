<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache de HTML para visitantes anônimos.
 *
 * Na Hostinger compartilhada o MySQL recusa conexões (erro 2002) com poucas
 * requisições simultâneas. Servir a página pronta do cache de arquivo evita
 * abrir conexão nas visitas repetidas. Roda antes do SubstituteBindings
 * (ver bootstrap/app.php) para que nem o route-model binding consulte o banco.
 */
class CachePublicPages
{
    public const HEADER = 'X-Page-Cache';

    /** Parâmetros de query que mudam o conteúdo da página. */
    private const VARYING_QUERY = ['page', 'kind'];

    /** Parâmetros ignorados (não mudam o HTML). */
    private const IGNORED_QUERY = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'ref'];

    /** Rotas com formulário, flash de sessão ou conteúdo por visitante. */
    private const EXCLUDED_ROUTES = ['contact', 'contact.store', 'blog.search', 'stats'];

    public function __construct(private readonly PageCache $cache) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->cacheKey($request);

        if ($key === null) {
            return $this->mark($next($request), 'BYPASS');
        }

        $token = $request->session()->token();

        if (($html = $this->cache->get($key)) !== null) {
            return response(str_replace(PageCache::TOKEN_PLACEHOLDER, $token, $html), 200, [
                'Content-Type' => 'text/html; charset=utf-8',
                self::HEADER => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($this->isCacheable($response)) {
            $this->cache->put($key, str_replace($token, PageCache::TOKEN_PLACEHOLDER, (string) $response->getContent()));
        }

        return $this->mark($response, 'MISS');
    }

    private function cacheKey(Request $request): ?string
    {
        if (! $request->isMethod('GET') || $request->user() !== null || $request->ajax()) {
            return null;
        }

        if (in_array($request->route()?->getName(), self::EXCLUDED_ROUTES, true) || $request->route() === null) {
            return null;
        }

        if ($request->session()->has('errors') || $request->session()->get('_flash.old', []) !== []) {
            return null;
        }

        $query = collect($request->query())->except(self::IGNORED_QUERY);
        if ($query->keys()->diff(self::VARYING_QUERY)->isNotEmpty() || $query->contains(fn ($v) => ! is_string($v))) {
            return null;
        }

        return $request->getHost().'/'.$request->path().'?'.http_build_query($query->sortKeys()->all());
    }

    private function isCacheable(Response $response): bool
    {
        return $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
    }

    private function mark(Response $response, string $state): Response
    {
        $response->headers->set(self::HEADER, $state);

        return $response;
    }
}
