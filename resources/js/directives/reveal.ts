import type { Directive } from 'vue';

export type RevealVariant = 'up' | 'left' | 'right' | 'scale';

export interface RevealOptions {
    delay?: number;
    variant?: RevealVariant;
}

export type RevealBindingValue = number | RevealOptions | undefined;

const observerCallbacks = new WeakMap<Element, () => void>();
let sharedObserver: IntersectionObserver | null = null;

function getObserver(): IntersectionObserver | null {
    if (typeof window === 'undefined' || !('IntersectionObserver' in window)) {
        return null;
    }

    if (!sharedObserver) {
        sharedObserver = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        const trigger = observerCallbacks.get(entry.target);
                        if (trigger) {
                            trigger();
                            observerCallbacks.delete(entry.target);
                        }
                        sharedObserver?.unobserve(entry.target);
                    }
                }
            },
            {
                threshold: 0.12,
                rootMargin: '0px 0px -40px 0px',
            },
        );
    }

    return sharedObserver;
}

function normalizeOptions(value: RevealBindingValue): Required<RevealOptions> {
    if (typeof value === 'number') {
        return { delay: value, variant: 'up' };
    }
    return {
        delay: value?.delay ?? 0,
        variant: value?.variant ?? 'up',
    };
}

export const revealDirective: Directive<HTMLElement, RevealBindingValue> = {
    mounted(el, binding) {
        const { delay, variant } = normalizeOptions(binding.value);
        el.dataset.reveal = variant;

        if (delay > 0) {
            el.style.transitionDelay = `${delay}ms`;
        }

        const reducedMotion =
            typeof window !== 'undefined' &&
            window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

        const observer = reducedMotion ? null : getObserver();
        if (!observer) {
            el.classList.add('is-revealed');
            return;
        }

        observerCallbacks.set(el, () => {
            el.classList.add('is-revealed');
        });
        observer.observe(el);
    },
    unmounted(el) {
        observerCallbacks.delete(el);
        sharedObserver?.unobserve(el);
    },
};
