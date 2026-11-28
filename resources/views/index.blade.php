@extends('layouts.app')

@section('title', 'Desenvolvedor full stack: projetos open source, blog e ferramentas')

@section('content')
    <div class="py-12" data-aos="fade-up" data-aos-delay="200">
        <span class="text-bulma-primary font-medium tracking-wide text-sm mb-4 block uppercase">DESENVOLVEDOR
            FULLSTACK</span>
        <h1 class="text-5xl md:text-6xl font-bold text-white mb-0 tracking-tight leading-tight">
            Gabriel Henrique da Silva
        </h1>
        <p class="mb-6 text-5xl md:text-6xl font-bold text-gray-400 tracking-tight leading-tight">
            Código limpo. Soluções robustas.
        </p>
        <p class="max-w-xl text-gray-400 pb-10 leading-relaxed">
            Desenvolvo para a web com PHP/Laravel e Node/TypeScript e, fora dela, apps desktop em C#/.NET e Rust.
            Aqui ficam meus projetos open source, os artigos que escrevo sobre o que aprendo e uma coleção de
            ferramentas gratuitas para devs.
        </p>

        <div class="flex flex-wrap gap-4">
            <a href="#blog"
                class="bg-bulma-primary hover:bg-opacity-90 text-neutral-900 font-bold py-3 px-6 rounded transition-all inline-flex items-center gap-2 transform hover:-translate-y-1">
                Ver últimos artigos
                <i data-lucide="arrow-down" class="w-4 h-4"></i>
            </a>
            <a href="{{ route('contact') }}"
                class="border border-neutral-700 hover:border-gray-500 text-white font-medium py-3 px-6 rounded transition-all bg-neutral-800 transform hover:-translate-y-1">
                Entrar em contato
            </a>
        </div>
    </div>

    <hr class="border-neutral-800 my-20" data-aos="fade-in">

    <x-about-section />

    <section id="projetos" class="mb-24 scroll-mt-32" aria-labelledby="projetos-titulo">
        <div class="flex flex-col md:flex-row justify-between md:items-end gap-4 mb-10" data-aos="fade-up">
            <div>
                <span class="text-bulma-primary font-bold tracking-wider text-sm uppercase">Open source</span>
                <h2 id="projetos-titulo" class="text-3xl md:text-4xl font-bold text-white mt-2">Projetos</h2>
            </div>
            <a href="{{ route('projects.index') }}"
                class="text-sm font-bold text-bulma-primary hover:text-white transition-colors inline-flex items-center gap-1.5">
                <span>Ver todos os projetos</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
            </a>
        </div>

        <ul class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach(\App\Support\Projects::featured() as $project)
                <li>@include('projects.partials.card', ['project' => $project, 'headingLevel' => 3])</li>
            @endforeach
        </ul>
    </section>

    <section id="servicos" class="mb-24 scroll-mt-32">
        <div class="flex items-end justify-between mb-12" data-aos="fade-right">
            <div>
                <span class="text-bulma-primary font-bold tracking-wider text-sm uppercase">O que eu faço</span>
                <h2 class="text-3xl md:text-4xl font-bold text-white mt-2">Soluções Especializadas</h2>
            </div>
            <div class="h-1 w-24 bg-bulma-primary hidden md:block rounded"></div>
        </div>

        <div class="flex flex-wrap justify-center gap-6">
            @foreach ($services as $service)
                <x-service-card :icon="$service['icon']" :title="$service['title']" :description="$service['description']"
                    :color="$service['color']" :delay="$service['delay']" />
            @endforeach
        </div>
    </section>

    {{-- TODO: Seção de ferramentas temporariamente desativada
    <section id="ferramentas" class="mb-24 py-10 border-t border-neutral-800 scroll-mt-32">
        <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4" data-aos="fade-up">
            <div>
                <h2 class="text-3xl font-bold text-white mb-2">Ferramentas Online</h2>
                <p class="text-gray-400 text-sm">Utilitários gratuitos para desenvolvedores</p>
            </div>
            <a href="{{ route('tools.index') }}"
                class="text-sm font-bold text-bulma-primary hover:text-white transition-colors">
                Ver todas as ferramentas <i data-lucide="arrow-right" class="w-4 h-4 inline-block ml-1"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach(array_slice($toolsList, 0, 4) as $tool)
                <a href="{{ route($tool['route']) }}"
                   class="group block p-6 bg-neutral-800/50 border border-neutral-700/50 rounded-xl hover:border-{{ $tool['color'] }}/50 hover:bg-neutral-800 transition-all duration-300"
                   data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 w-12 h-12 flex items-center justify-center rounded-lg bg-neutral-700/50 text-{{ $tool['color'] }} group-hover:bg-{{ $tool['color'] }}/10 transition-colors">
                            <i data-lucide="{{ $tool['icon'] }}" class="w-6 h-6"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg font-semibold text-white group-hover:text-{{ $tool['color'] }} transition-colors">
                                {{ $tool['name'] }}
                            </h3>
                            <p class="text-sm text-gray-400 mt-1">
                                {{ $tool['description'] }}
                            </p>
                        </div>
                        <div class="flex-shrink-0 text-gray-600 group-hover:text-{{ $tool['color'] }} transition-colors">
                            <i data-lucide="arrow-right" class="w-5 h-5"></i>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    --}}

    <section id="blog" class="mb-24 py-10 border-t border-neutral-800 scroll-mt-32">
        <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4" data-aos="fade-up">
            <div>
                <h2 class="text-3xl font-bold text-white mb-2">Últimos Artigos</h2>
                <p class="text-gray-400 text-sm">Direto do blog</p>
            </div>
            <a href="{{ route('blog.index') }}"
                class="text-sm font-bold text-bulma-primary hover:text-white transition-colors inline-flex items-center gap-1.5">
                <span>Ver todos os posts</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($posts as $post)
                <x-blog-post-card :post="$post" />
            @empty
                <div class="col-span-full text-center py-8">
                    <p class="text-gray-400 mb-4">Acesse o blog para conferir o conteúdo completo.</p>
                    <a href="{{ route('blog.index') }}"
                        class="inline-block px-6 py-2 border border-bulma-primary text-bulma-primary rounded hover:bg-bulma-primary hover:text-neutral-900 transition-colors">
                        Acessar Blog
                    </a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
