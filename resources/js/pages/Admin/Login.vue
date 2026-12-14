<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Lock, ShieldCheck, User } from 'lucide-vue-next';
import { watch } from 'vue';
import { login as loginAction } from '@/actions/App/Http/Controllers/Admin/AuthController';
import { index as homeIndex } from '@/actions/App/Http/Controllers/HomeController';
import SeoHead from '@/components/common/SeoHead.vue';
import ToastContainer from '@/components/common/ToastContainer.vue';
import { useToast } from '@/composables/useToast';
import type { SeoMetaPayload } from '@/types/content';

defineProps<{
    seo: SeoMetaPayload;
}>();

const page = usePage();
const toast = useToast();

watch(
    () => page.props.flash?.toast,
    (flashToast) => {
        if (flashToast?.message) {
            toast.show(flashToast.message, flashToast.type ?? 'info');
        }
    },
    { immediate: true },
);

const form = useForm({
    login: '',
    password: '',
    remember: true,
});

function handleSubmit() {
    form.submit(loginAction(), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div>
        <SeoHead :seo="seo" />

        <main
            class="flex min-h-screen items-center justify-center bg-dark px-6 py-16"
        >
            <div
                class="w-full max-w-md border border-gold/25 bg-surface p-8 shadow-2xl"
            >
                <div class="mb-8 flex items-center justify-between">
                    <Link
                        :href="homeIndex.url()"
                        prefetch
                        class="inline-flex items-center gap-2 text-[11px] tracking-[.2em] text-white/50 uppercase transition hover:text-gold"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Beranda</span>
                    </Link>

                    <img
                        :src="
                            page.props.site.brand.logoUrl ||
                            '/images/emblem.webp'
                        "
                        :alt="page.props.site.brand.name"
                        class="h-10 w-auto object-contain"
                    />
                </div>

                <p
                    class="flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                >
                    <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
                    Restricted Access
                </p>
                <h1
                    class="mt-2 font-heading text-4xl font-bold tracking-wide uppercase"
                >
                    ADMIN <span class="text-gold">LOGIN.</span>
                </h1>
                <p class="mt-2 text-xs leading-relaxed text-white/50">
                    Masuk dengan akun admin untuk mengelola konten beranda,
                    tombol CTA, gambar, dan data anggota faksi.
                </p>

                <form class="mt-7 space-y-5" @submit.prevent="handleSubmit">
                    <div>
                        <label
                            for="admin-login"
                            class="mb-2 block text-[10px] tracking-[.25em] text-white/60 uppercase"
                        >
                            Username atau Email
                        </label>
                        <div class="relative">
                            <User
                                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-white/35"
                                aria-hidden="true"
                            />
                            <input
                                id="admin-login"
                                v-model="form.login"
                                type="text"
                                autocomplete="username"
                                required
                                placeholder="username atau email admin"
                                class="w-full border border-white/15 bg-dark py-3 pr-4 pl-10 text-sm text-cream placeholder:text-white/30 focus:border-gold"
                            />
                        </div>
                        <p
                            v-if="form.errors.login"
                            role="alert"
                            class="mt-1.5 text-xs text-red-400"
                        >
                            {{ form.errors.login }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="admin-password"
                            class="mb-2 block text-[10px] tracking-[.25em] text-white/60 uppercase"
                        >
                            Password
                        </label>
                        <div class="relative">
                            <Lock
                                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-white/35"
                                aria-hidden="true"
                            />
                            <input
                                id="admin-password"
                                v-model="form.password"
                                type="password"
                                autocomplete="current-password"
                                required
                                placeholder="Masukkan password admin..."
                                class="w-full border border-white/15 bg-dark py-3 pr-4 pl-10 text-sm text-cream placeholder:text-white/30 focus:border-gold"
                            />
                        </div>
                        <p
                            v-if="form.errors.password"
                            role="alert"
                            class="mt-1.5 text-xs text-red-400"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <label
                        class="flex cursor-pointer items-center gap-2.5 text-xs text-white/60 select-none"
                    >
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded-sm border-white/20 bg-dark text-gold focus:ring-gold"
                        />
                        <span>Ingat sesi login saya</span>
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full cursor-pointer bg-gold py-3.5 text-xs font-bold tracking-[.2em] text-dark uppercase transition hover:bg-cream disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? 'Memverifikasi...'
                                : 'Masuk Dashboard'
                        }}
                    </button>
                </form>
            </div>

            <ToastContainer />
        </main>
    </div>
</template>
