// Consentimento LGPD + Google Consent Mode v2 (modo básico).
// Nenhum script do Google é carregado antes do aceite. A escolha fica no
// localStorage (por navegador) e pode ser trocada em "Preferências de cookies".

const STORAGE_KEY = "consent.v1";
const GRANTED = "granted";
const DENIED = "denied";

const readChoice = () => {
    try {
        return localStorage.getItem(STORAGE_KEY);
    } catch {
        return null;
    }
};

const saveChoice = (value) => {
    try {
        localStorage.setItem(STORAGE_KEY, value);
    } catch {
        // Sem storage (aba anônima restrita): vale só para esta página.
    }
};

const readConfig = () => {
    const el = document.getElementById("consent-config");
    if (!el) return null;
    try {
        return JSON.parse(el.textContent);
    } catch {
        return null;
    }
};

const addScript = (src, crossOrigin = false) => {
    const script = document.createElement("script");
    script.async = true;
    script.src = src;
    if (crossOrigin) script.crossOrigin = "anonymous";
    document.head.appendChild(script);
};

let loaded = false;

const loadGoogle = (config) => {
    if (loaded || !config || typeof window.gtag !== "function") return;
    loaded = true;

    window.gtag("consent", "update", {
        ad_storage: GRANTED,
        ad_user_data: GRANTED,
        ad_personalization: GRANTED,
        analytics_storage: GRANTED,
    });

    if (config.analytics) {
        addScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(config.analytics)}`);
        window.gtag("js", new Date());
        window.gtag("config", config.analytics, { anonymize_ip: true, transport_type: "beacon" });
    }

    if (config.ads) {
        addScript(
            `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(config.ads)}`,
            true,
        );
    }
};

export function initConsent() {
    const banner = document.getElementById("consent-banner");
    const config = readConfig();

    const showBanner = () => {
        if (!banner) return;
        banner.hidden = false;
        banner.querySelector("[data-consent]")?.focus({ preventScroll: true });
    };

    banner?.querySelectorAll("[data-consent]").forEach((button) => {
        button.addEventListener("click", () => {
            const choice = button.dataset.consent === GRANTED ? GRANTED : DENIED;
            const hadGranted = readChoice() === GRANTED;
            saveChoice(choice);
            banner.hidden = true;

            if (choice === GRANTED) {
                loadGoogle(config);
            } else if (hadGranted || loaded) {
                // Scripts já carregados não "descarregam": recarrega sem eles.
                window.location.reload();
            }
        });
    });

    document.querySelectorAll("[data-consent-open]").forEach((button) => {
        button.addEventListener("click", showBanner);
    });

    const choice = readChoice();
    if (choice === GRANTED) {
        loadGoogle(config);
    } else if (choice === null && config) {
        showBanner();
    }
}
