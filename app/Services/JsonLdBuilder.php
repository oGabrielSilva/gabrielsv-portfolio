<?php

namespace App\Services;

use App\Models\Post;
use App\Support\CanonicalUrl;

class JsonLdBuilder
{
    public function forPost(Post $post): array
    {
        $author = $post->author;
        $primaryCategory = $post->categories->first();
        $tags = $post->categories->pluck('name')->merge($post->tags->pluck('name'))->unique()->values()->all();

        $image = route('og.post', $post);
        $coverUrl = $post->getFirstMediaUrl('cover');
        if ($coverUrl !== '') {
            $image = $coverUrl;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $post->meta_description ?: $post->excerpt ?: $post->title,
            'image' => $image,
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'wordCount' => (int) $post->reading_time * 200,
            'timeRequired' => 'PT'.(int) $post->reading_time.'M',
            'articleSection' => $primaryCategory?->name,
            'keywords' => implode(', ', $tags),
            'inLanguage' => 'pt-BR',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $this->absolute(route('blog.show', $post)),
            ],
            'author' => [
                '@type' => 'Person',
                '@id' => $this->personId(),
                'name' => $author?->name ?? config('site.author.name'),
                'url' => $this->absolute('/sobre'),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('favicon.svg'),
                ],
            ],
        ];
    }

    /**
     * App -> SoftwareApplication, biblioteca -> SoftwareSourceCode, site -> WebSite.
     */
    public function forProject(array $project): array
    {
        $type = match ($project['kind']) {
            'app' => 'SoftwareApplication',
            'library' => 'SoftwareSourceCode',
            default => 'WebSite',
        };
        $links = $project['links'];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => $type,
            'name' => $project['name'],
            'description' => $project['tagline'],
            'url' => $links['landing'] ?? $links['site'] ?? $links['npm'] ?? $this->absolute('/projetos/'.$project['slug']),
            'mainEntityOfPage' => $this->absolute('/projetos/'.$project['slug']),
            'image' => $project['image'] ? $this->absolute('/'.$project['image']) : null,
            'codeRepository' => $type === 'SoftwareSourceCode' ? ($links['github'] ?? null) : null,
            'sameAs' => $type !== 'SoftwareSourceCode' ? ($links['github'] ?? null) : null,
            'programmingLanguage' => $type === 'SoftwareSourceCode' ? $project['stack'][0] : null,
            'applicationCategory' => $type === 'SoftwareApplication' ? 'UtilitiesApplication' : null,
            'operatingSystem' => $type === 'SoftwareApplication' ? $project['platform'] : null,
            'downloadUrl' => $links['download'] ?? null,
            'offers' => $type === 'SoftwareApplication' ? ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BRL'] : null,
            'license' => $project['license'] ? 'https://opensource.org/licenses/'.$project['license'] : null,
            'inLanguage' => 'pt-BR',
            'author' => ['@id' => $this->personId()],
        ], fn ($v) => $v !== null);
    }

    public function forWebsite(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => config('app.name'),
            'url' => $this->absolute('/'),
            'inLanguage' => 'pt-BR',
            'author' => ['@id' => $this->personId()],
        ];
    }

    public function forPerson(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            '@id' => $this->personId(),
            'name' => config('site.author.name'),
            'alternateName' => config('site.author.short_name'),
            'jobTitle' => config('site.author.role'),
            'description' => config('site.author.bio'),
            'url' => $this->absolute('/sobre'),
            'image' => $this->absolute('/img/hero-512.jpg'),
            'knowsAbout' => config('site.author.knows_about', []),
            'sameAs' => array_values(array_unique(array_filter([
                config('site.social.github'),
                config('site.social.linkedin'),
                ...collect(config('projects', []))->pluck('links.github')->all(),
            ]))),
        ];
    }

    private function personId(): string
    {
        return $this->absolute('/').'#person';
    }

    private function absolute(string $url): string
    {
        return CanonicalUrl::for($url) ?: rtrim((string) config('app.url'), '/');
    }

    public function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(function (array $item, int $i) {
                return [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $item['name'],
                    'item' => $item['url'] ?? null,
                ];
            })->all(),
        ];
    }
}
