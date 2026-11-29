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
 *
 * As chaves são limitadas para o cache não crescer sem fim: só entram
 * `page` inteiro que exista de fato (o controller informa a última página)
 * e `kind` da lista de config('site.kind_labels').
 */
class CachePublicPages
{
    public const HEADER = 'X-Page-Cache';

    /** Atributo da request em que listas paginadas informam a última página. */
    public const LAST_PAGE_ATTRIBUTE = 'page_cache.last_page';

    /** Parâmetros ignorados (não mudam o HTML). */
    private const IGNORED_QUERY = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'ref'];

    /** Rotas com formulário, flash de sessão ou conteúdo por visitante. */
    private const EXCLUDED_ROUTES = ['contact', 'contact.store', 'blog.search', 'stats'];

    public function __construct(private readonly PageCache $cache) {}

    public function handle(Request $request, Closure $next): Response
    {
        $query = $this->cacheableQuery($request);

        if ($query === null) {
            return $this->mark($next($request), 'BYPASS');
        }

        $key = $request->getHost().'/'.$request->path().'?'.http_build_query($query);
        $token = $request->session()->token();

        if (($html = $this->cache->get($key)) !== null) {
            return response(str_replace(PageCache::TOKEN_PLACEHOLDER, $token, $html), 200, [
                'Content-Type' => 'text/html; charset=utf-8',
                self::HEADER => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($this->isCacheable($request, $response, $query)) {
            $this->cache->put($key, str_replace($token, PageCache::TOKEN_PLACEHOLDER, (string) $response->getContent()));
        }

        return $this->mark($response, 'MISS');
    }

    /**
     * Query normalizada que entra na chave, ou null para não usar o cache.
     *
     * @return array<string, string>|null
     */
    private function cacheableQuery(Request $request): ?array
    {
        if (! $request->isMethod('GET') || $request->user() !== null || $request->ajax()) {
            return null;
        }

        if ($request->route() === null || in_array($request->route()->getName(), self::EXCLUDED_ROUTES, true)) {
            return null;
        }

        if ($request->session()->has('errors') || $request->session()->get('_flash.old', []) !== []) {
            return null;
        }

        $query = collect($request->query())->except(self::IGNORED_QUERY);

        if ($query->keys()->diff(['page', 'kind'])->isNotEmpty() || $query->contains(fn ($v) => ! is_string($v))) {
            return null;
        }

        // page: inteiro positivo sem zero à esquerda (até 6 dígitos); 1 = sem page.
        if ($query->has('page')) {
            if (! preg_match('/^[1-9]\d{0,5}$/', $query['page'])) {
                return null;
            }
            if ($query['page'] === '1') {
                $query->forget('page');
            }
        }

        if ($query->has('kind') && ! array_key_exists($query['kind'], config('site.kind_labels', []))) {
            return null;
        }

        return $query->sortKeys()->all();
    }

    /**
     * @param  array<string, string>  $query
     */
    private function isCacheable(Request $request, Response $response, array $query): bool
    {
        if ($response->getStatusCode() !== 200 || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        // Só guarda páginas que existem: a lista paginada informa a última.
        if (isset($query['page'])) {
            $lastPage = $request->attributes->get(self::LAST_PAGE_ATTRIBUTE);

            return is_int($lastPage) && (int) $query['page'] <= $lastPage;
        }

        return true;
    }

    private function mark(Response $response, string $state): Response
    {
        $response->headers->set(self::HEADER, $state);

        return $response;
    }
}
