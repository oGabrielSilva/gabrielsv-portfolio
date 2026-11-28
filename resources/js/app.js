import AOS from "aos";
import "aos/dist/aos.css";
import "preline";
import "./bootstrap";
import "./spotlight";
import "./reading-progress";
import "./toc-spy";
import "./code-copy";
import "./share-copy";
import "./back-to-top";
import "./card-link";
import { renderIcons } from "./lucide-icons";
import { initConsent } from "./consent";

document.addEventListener("DOMContentLoaded", () => {
    AOS.init({
        // Sem animação de entrada para quem pede menos movimento.
        disable: () => window.matchMedia("(prefers-reduced-motion: reduce)").matches,
        once: true,
        offset: 50,
        duration: 800,
        easing: "ease-out-cubic",
    });

    renderIcons();
    initConsent();

    const btn = document.getElementById("mobile-menu-btn");
    const menu = document.getElementById("mobile-menu");
    const iconPath = btn?.querySelector("path");

    const paths = {
        hamburger: "M3 4H21V6H3V4ZM3 11H21V13H3V11ZM3 18H21V20H3V18Z",
        close: "M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z",
    };

    if (btn && menu) {
        const OPEN_CLASS = "max-h-[80vh]";
        const CLOSED_CLASS = "max-h-0";

        const toggleMenu = (forceClose = false) => {
            const isClosed = menu.classList.contains(CLOSED_CLASS);

            if (forceClose && isClosed) return;

            menu.classList.toggle(CLOSED_CLASS);
            menu.classList.toggle(OPEN_CLASS);
            menu.classList.toggle("opacity-0");
            menu.classList.toggle("opacity-100");

            const isOpen = !menu.classList.contains(CLOSED_CLASS);
            btn.setAttribute("aria-expanded", isOpen);

            if (iconPath) {
                iconPath.setAttribute(
                    "d",
                    isOpen ? paths.close : paths.hamburger,
                );
            }
        };

        btn.addEventListener("click", () => toggleMenu());

        menu.addEventListener("click", (e) => {
            if (e.target.closest("a")) {
                toggleMenu(true);
            }
        });

        window.addEventListener("resize", () => {
            if (window.innerWidth >= 768) toggleMenu(true);
        });
    }
});
