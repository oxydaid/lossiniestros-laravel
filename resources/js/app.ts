import { createInertiaApp, router } from '@inertiajs/vue3';
import { revealDirective } from '@/directives/reveal';
import type { ThemePalette } from '@/types/content';
import { applyThemePalette } from '@/utils/theme';

const appName = import.meta.env.VITE_APP_NAME || "The Brandall's 94th";

void createInertiaApp({
    title: (title) => (title ? title : appName),
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
        app.directive('reveal', revealDirective);
    },
    progress: {
        color: 'var(--color-gold)',
    },
}).then(() => {
    // The first paint uses colours injected by the server; later visits may carry a new theme.
    router.on('success', (event) =>
        applyThemePalette(
            (event.detail.page.props.site as { theme?: ThemePalette })?.theme,
        ),
    );
    if (typeof window !== 'undefined') {
        requestAnimationFrame(() => window.__lstAppMounted?.());
    }
});
