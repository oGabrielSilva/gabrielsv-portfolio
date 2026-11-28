@extends('layouts.blog')

@section('title', 'Projetos open source')
@section('description', 'Projetos de Gabriel Henrique da Silva: Caixa-Preta, Inspectre, decifra.js, vereda-cli e Rota42, com links para GitHub, npm e download.')
@section('post_title', 'Projetos')

@push('jsonld')
    <script type="application/ld+json">
    {!! json_encode(app(\App\Services\JsonLdBuilder::class)->breadcrumbs([
        ['name' => 'Início', 'url' => url('/')],
        ['name' => 'Projetos', 'url' => route('projects.index')],
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')
    <div class="space-y-10">
        <x-blog.breadcrumbs :items="[
            ['name' => 'Início', 'url' => url('/')],
            ['name' => 'Projetos'],
        ]" />

        <header class="space-y-3">
            <h1 class="text-4xl font-bold leading-tight text-white sm:text-5xl">Projetos</h1>
            <p class="text-lg leading-relaxed text-gray-400 sm:text-xl">
                Apps, bibliotecas e sites que construo e mantenho. Quase todos são open source.
            </p>
        </header>

        <ul class="grid gap-4 sm:grid-cols-2">
            @foreach($projects as $project)
                <li>
                    @include('projects.partials.card', ['project' => $project, 'headingLevel' => 2])
                </li>
            @endforeach
        </ul>
    </div>
@endsection
