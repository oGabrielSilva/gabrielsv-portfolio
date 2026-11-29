{{-- Google Consent Mode v2, modo básico: nenhum script do Google é carregado
     antes do aceite. Aqui só ficam o padrão "denied" e os IDs que o
     resources/js/consent.js usa depois que o visitante aceita. O HTML é igual
     para todos os visitantes (seguro para o cache de página). --}}
@if (! empty($consentIds))
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
        });
    </script>
    <script type="application/json" id="consent-config">{!! json_encode($consentIds, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
