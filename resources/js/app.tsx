import { createRoot } from "react-dom/client";
import type { ComponentType } from "react";

/**
 * Islands: Blade renders the page and a server-side fallback inside each
 * `[data-island]` element; React replaces it with the interactive version.
 */
type Loader = () => Promise<{ default: ComponentType<Record<string, unknown>> }>;

const islands: Record<string, Loader> = {
    Pipeline: () => import("./islands/pipeline"),
    UseCases: () => import("./islands/use-cases"),
    Faq: () => import("./islands/faq"),
    MobileNav: () => import("./islands/mobile-nav"),
    ContactForm: () => import("./islands/contact-form"),
    DataTable: () => import("./islands/data-table"),
    DashboardCharts: () => import("./islands/dashboard-charts"),
};

function mount(el: HTMLElement) {
    const name = el.dataset.island ?? "";
    const load = islands[name];
    if (!load) return;
    let props: Record<string, unknown> = {};
    try {
        props = JSON.parse(el.dataset.props ?? "{}");
    } catch {
        // Bad props: keep the server fallback rather than render a broken island.
        return;
    }
    void load().then(({ default: Island }) => {
        createRoot(el).render(<Island {...props} />);
        el.removeAttribute("data-island-pending");
    });
}

document.querySelectorAll<HTMLElement>("[data-island]").forEach(mount);

/* Header gains a hairline shadow once the page scrolls under it. */
const header = document.querySelector<HTMLElement>("[data-site-header]");
if (header) {
    const onScroll = () => header.toggleAttribute("data-scrolled", window.scrollY > 8);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
}
