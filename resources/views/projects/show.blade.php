@extends('layouts.blog')

@section('title', $project['name'].': '.mb_strtolower(\App\Support\Projects::KIND_LABELS[$project['kind']]).($project['license'] ? ' open source' : ''))
@section('description', $project['tagline'])
@section('post_title', $project['name'])
@if($project['image'])
    @section('og_image', asset($project['image']))
@endif

@push('jsonld')
    <script type="application/ld+json">
    {!! json_encode(app(\App\Services\JsonLdBuilder::class)->forProject($project), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script type="application/ld+json">
    {!! json_encode(app(\App\Services\JsonLdBuilder::class)->breadcrumbs([
        ['name' => 'Início', 'url' => url('/')],
        ['name' => 'Projetos', 'url' => route('projects.index')],
        ['name' => $project['name'], 'url' => route('projects.show', $project['slug'])],
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')
    <article class="space-y-10">
        <x-blog.breadcrumbs :items="[
            ['name' => 'Início', 'url' => url('/')],
            ['name' => 'Projetos', 'url' => route('projects.index')],
            ['name' => $project['name']],
        ]" />

        <header class="space-y-4">
            <p class="text-sm font-medium uppercase tracking-wide text-bulma-primary">
                {{ \App\Support\Projects::KIND_LABELS[$project['kind']] }} · {{ $project['status'] }}
            </p>
            <h1 class="text-4xl font-bold leading-tight text-white sm:text-5xl">{{ $project['name'] }}</h1>
            <p class="text-lg leading-relaxed text-gray-300 sm:text-xl">{{ $project['tagline'] }}</p>

            <div class="flex flex-wrap gap-3 pt-2">
                @foreach($links as $link)
                    <a href="{{ $link['url'] }}" rel="noopener" target="_blank"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors {{ $loop->first ? 'bg-bulma-primary text-neutral-950 hover:bg-bulma-primary/85' : 'border border-neutral-700 bg-neutral-800 text-white hover:border-gray-400' }}">
                        <i data-lucide="{{ $link['icon'] }}" class="size-4" aria-hidden="true"></i>
                        {{ $link['label'] }}
                        <span class="sr-only">(abre em nova aba)</span>
                    </a>
                @endforeach
            </div>
        </header>

        @if($project['image'])
            @php([$imgW, $imgH] = @getimagesize(public_path($project['image'])) ?: [null, null])
            <figure class="overflow-hidden rounded-xl border border-neutral-800 bg-neutral-800/40 {{ $imgW && $imgW < 400 ? 'flex justify-center p-8' : '' }}">
                <img src="{{ asset($project['image']) }}" alt="{{ $project['image_alt'] }}"
                    @if($imgW) width="{{ $imgW }}" height="{{ $imgH }}" @endif
                    class="{{ $imgW && $imgW < 400 ? 'size-32' : 'h-auto w-full' }}" decoding="async">
            </figure>
        @endif

        <section class="space-y-4" aria-labelledby="sobre-projeto">
            <h2 id="sobre-projeto" class="text-2xl font-bold text-white">O que é</h2>
            @foreach($project['description'] as $paragraph)
                <p class="leading-relaxed text-gray-300">{{ $paragraph }}</p>
            @endforeach
        </section>

        <section class="space-y-4" aria-labelledby="destaques">
            <h2 id="destaques" class="text-2xl font-bold text-white">Destaques</h2>
            <ul class="list-disc space-y-2 pl-5 text-gray-300 marker:text-bulma-primary">
                @foreach($project['highlights'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </section>

        <section class="space-y-4" aria-labelledby="ficha">
            <h2 id="ficha" class="text-2xl font-bold text-white">Ficha técnica</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[max-content_1fr]">
                <dt class="text-gray-400">Stack</dt>
                <dd class="text-gray-200">{{ implode(', ', $project['stack']) }}</dd>
                <dt class="text-gray-400">Plataforma</dt>
                <dd class="text-gray-200">{{ $project['platform'] }}</dd>
                @if($project['license'])
                    <dt class="text-gray-400">Licença</dt>
                    <dd class="text-gray-200">{{ $project['license'] }}</dd>
                @endif
            </dl>
        </section>

        @if($relatedPosts->isNotEmpty())
            <section class="space-y-4" aria-labelledby="no-blog">
                <h2 id="no-blog" class="text-2xl font-bold text-white">No blog</h2>
                <ul class="space-y-3">
                    @foreach($relatedPosts as $post)
                        <li>
                            <a href="{{ route('blog.show', $post->slug) }}" class="font-medium text-bulma-primary hover:underline">{{ $post->title }}</a>
                            @if($post->excerpt)
                                <p class="text-sm text-gray-400">{{ $post->excerpt }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <p>
            <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-bulma-primary hover:underline">
                <i data-lucide="arrow-left" class="size-4" aria-hidden="true"></i>
                Todos os projetos
            </a>
        </p>
    </article>
@endsection
