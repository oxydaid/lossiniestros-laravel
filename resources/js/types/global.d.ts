import type { createHeadManager, Page, Router } from '@inertiajs/core';
import type { Directive } from 'vue';
import type { RevealBindingValue } from '@/directives/reveal';
import type { User } from '@/types/auth';
import type { FlashToast, SiteLayoutProps } from '@/types/content';

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            site: SiteLayoutProps;
            auth: {
                user:
                    | (Pick<User, 'id' | 'name' | 'email'> & {
                          isMember: boolean;
                          role: 'admin' | 'officer' | 'author' | 'member';
                      })
                    | null;
                storageMode: {
                    database: string;
                    media: string;
                } | null;
            };
            flash: {
                toast: FlashToast | null;
                account: {
                    member: string;
                    username: string;
                    password: string;
                } | null;
            };
            [key: string]: unknown;
        };
    }
}

declare global {
    interface Window {
        __lstAppMounted?: () => void;
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
        vReveal: Directive<HTMLElement, RevealBindingValue>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
