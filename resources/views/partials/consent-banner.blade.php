{{-- Banner de consentimento (LGPD). Fica oculto; o resources/js/consent.js
     mostra quando ainda não há escolha ou quando o visitante clica em
     "Preferências de cookies". "Aceitar" e "Recusar" têm o mesmo destaque. --}}
@php($consentButton = 'inline-flex min-h-10 items-center justify-center rounded-lg border border-neutral-600 bg-neutral-800 px-4 py-2 text-sm font-medium text-white transition-colors hover:border-bulma-primary hover:text-bulma-primary focus-visible:outline-2 focus-visible:outline-bulma-primary')
<section id="consent-banner" hidden role="region" aria-labelledby="consent-title"
    class="fixed inset-x-4 bottom-4 z-[60] mx-auto max-w-2xl rounded-xl border border-neutral-700 bg-neutral-900/95 p-5 shadow-2xl backdrop-blur sm:inset-x-6">
    <h2 id="consent-title" class="text-base font-semibold text-white">Cookies e privacidade</h2>
    <p class="mt-2 text-sm leading-relaxed text-gray-300">
        Uso o Google Analytics para medir audiência e o Google AdSense para exibir anúncios que ajudam a manter o site.
        Eles só são carregados se você aceitar. Os cookies essenciais funcionam de qualquer jeito.
        <a href="{{ route('legal.show', 'cookies') }}" class="text-bulma-primary underline underline-offset-2">Política de cookies</a>.
    </p>
    <div class="mt-4 flex flex-wrap gap-3">
        <button type="button" data-consent="denied" class="{{ $consentButton }}">Recusar</button>
        <button type="button" data-consent="granted" class="{{ $consentButton }}">Aceitar</button>
    </div>
</section>
