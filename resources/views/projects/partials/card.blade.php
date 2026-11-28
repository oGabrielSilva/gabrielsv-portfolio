{{-- Cartão de projeto: usado em /projetos e na home. $headingLevel: 2 ou 3. --}}
@php($tag = 'h'.($headingLevel ?? 3))
<a href="{{ route('projects.show', $project['slug']) }}"
    class="group flex h-full flex-col gap-4 rounded-xl border border-neutral-800 bg-neutral-800/40 p-6 transition-colors hover:border-bulma-primary/50 hover:bg-neutral-800 focus-visible:border-bulma-primary">
    <div class="flex items-center gap-3">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-neutral-700/50 text-bulma-primary">
            <i data-lucide="{{ $project['icon'] }}" class="size-5" aria-hidden="true"></i>
        </span>
        <div class="min-w-0">
            <{{ $tag }} class="text-lg font-semibold text-white group-hover:text-bulma-primary">{{ $project['name'] }}</{{ $tag }}>
            <p class="text-xs uppercase tracking-wide text-gray-400">
                {{ \App\Support\Projects::KIND_LABELS[$project['kind']] }} · {{ $project['status'] }}
            </p>
        </div>
    </div>
    <p class="text-sm leading-relaxed text-gray-300">{{ $project['tagline'] }}</p>
    <ul class="mt-auto flex flex-wrap gap-2" aria-label="Tecnologias">
        @foreach(array_slice($project['stack'], 0, 4) as $tech)
            <li class="rounded-full border border-neutral-700 px-2.5 py-0.5 text-xs text-gray-300">{{ $tech }}</li>
        @endforeach
    </ul>
</a>
