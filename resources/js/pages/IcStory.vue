<script setup lang="ts">
import { router, useHttp, usePage } from '@inertiajs/vue3';
import { Copy, Sparkles, UserCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { generate } from '@/actions/App/Http/Controllers/IcStoryController';
import { updateBio } from '@/actions/App/Http/Controllers/ProfileController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload } from '@/types/content';
import { renderSafeMarkdown } from '@/utils/markdown';

defineOptions({ layout: AppLayout });

defineProps<{
    available: boolean;
    quota: { remaining: number; max: number; resetIn: number };
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const page = usePage();
const isMember = computed(() => page.props.auth?.user?.isMember ?? false);

const form = useHttp<
    {
        mode: 'guided' | 'raw';
        name: string;
        alias: string;
        origin: string;
        vibe: string;
        quote: string;
        background: string;
        turning: string;
        traits: string;
        goal: string;
        draft: string;
    },
    { markdown: string }
>({
    mode: 'guided',
    name: '',
    alias: '',
    origin: '',
    vibe: 'raw',
    quote: '',
    background: '',
    turning: '',
    traits: '',
    goal: '',
    draft: '',
});

const vibes = [
    { value: 'raw', label: 'Raw Street (Keras & Jalanan)' },
    { value: 'cold', label: 'Cold & Silent (Dingin & Misterius)' },
    { value: 'og', label: 'Old School OG (Loyal & Kehormatan)' },
];

const markdown = ref('');
const view = ref<'preview' | 'markdown'>('preview');
const html = computed(() => renderSafeMarkdown(markdown.value));

function submit() {
    form.submit(generate(), {
        onSuccess: (response) => {
            markdown.value = response.markdown;
            view.value = 'preview';
        },
        onHttpException: (response) => {
            let message = 'Gagal membuat cerita. Coba lagi.';
            if (response.status === 429) {
                message = 'Batas pembuatan cerita tercapai. Coba lagi nanti.';
            } else if (response.status === 502 || response.status === 503) {
                message = JSON.parse(response.data).message;
            }
            toast.error(message);
        },
        onNetworkError: () => {
            toast.error('Koneksi bermasalah. Coba lagi.');
        },
        // Failed and rejected attempts count too, so always ask the server again.
        onFinish: () => router.reload({ only: ['quota'] }),
    });
}

function loadExample() {
    Object.assign(form, {
        mode: 'guided',
        name: 'Mateo Reyes',
        alias: 'El Cuervo',
        origin: 'El Corona, pinggiran selatan',
        vibe: 'raw',
        quote: '',
        background:
            'Besar di gang sempit El Corona, terbiasa tidur ditemani suara sirine. Turun ke jalan sejak belasan tahun demi bertahan hidup.',
        turning:
            'Dikhianati teman sekampung sampai dua tahun di tahanan. Saat bebas tidak ada yang menyambut.',
        traits: 'Loyal pada satu bendera, Tato gagak di lengan kiri, Cekatan urusan motor',
        goal: 'Menjaga blok dan jalur pasokan di Vice Side.',
    });
}

function reset() {
    form.resetAndClearErrors();
    markdown.value = '';
}

function applyToProfile() {
    if (
        !window.confirm(
            'Bio di profil Anda akan diganti dengan cerita ini. Lanjutkan?',
        )
    ) {
        return;
    }
    router.post(updateBio(), { bio: markdown.value });
}

async function copy() {
    try {
        await navigator.clipboard.writeText(markdown.value);
        toast.success('Markdown disalin!');
    } catch {
        view.value = 'markdown';
        toast.error(
            'Tidak bisa menyalin otomatis. Salin manual dari tab Markdown.',
        );
    }
}

const tabClass = (active: boolean) => [
    'cursor-pointer border px-4 py-2 text-[11px] tracking-[.18em] uppercase transition',
    active
        ? 'border-gold bg-gold/15 text-gold'
        : 'border-white/15 text-white/60 hover:text-white',
];
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6">
        <div v-reveal class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[10px] tracking-[.3em] text-gold uppercase">
                    Dossier Karakter
                </p>
                <h1
                    class="mt-1 font-heading text-4xl font-bold text-cream uppercase sm:text-6xl"
                >
                    IC Story <span class="text-gold">Generator.</span>
                </h1>
            </div>
            <div class="flex gap-2">
                <UiButton type="button" variant="outline" @click="loadExample">
                    Isi Contoh
                </UiButton>
                <UiButton type="button" variant="outline" @click="reset">
                    Reset
                </UiButton>
            </div>
        </div>

        <p
            v-if="!available"
            class="mt-6 border border-amber-500/40 bg-amber-500/10 p-4 text-sm text-amber-200"
        >
            Generator belum diaktifkan oleh admin.
        </p>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <UiCard class="p-5 sm:p-6">
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            :class="tabClass(form.mode === 'guided')"
                            :aria-pressed="form.mode === 'guided'"
                            @click="form.mode = 'guided'"
                        >
                            Mode Formulir
                        </button>
                        <button
                            type="button"
                            :class="tabClass(form.mode === 'raw')"
                            :aria-pressed="form.mode === 'raw'"
                            @click="form.mode = 'raw'"
                        >
                            Rapikan Draf
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <UiLabel for="ic-name">Nama Lengkap IC *</UiLabel>
                            <UiInput
                                id="ic-name"
                                v-model="form.name"
                                maxlength="80"
                                required
                            />
                            <p
                                v-if="form.errors.name"
                                class="text-xs text-red-300"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <UiLabel for="ic-alias">Julukan Jalanan</UiLabel>
                            <UiInput
                                id="ic-alias"
                                v-model="form.alias"
                                maxlength="80"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <UiLabel for="ic-origin"
                                >Kota / Kawasan Asal</UiLabel
                            >
                            <UiInput
                                id="ic-origin"
                                v-model="form.origin"
                                maxlength="120"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <UiLabel for="ic-vibe">Gaya Bahasa</UiLabel>
                            <UiSelect
                                id="ic-vibe"
                                v-model="form.vibe"
                                :options="vibes"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <UiLabel for="ic-quote">Quote / Prinsip Hidup</UiLabel>
                        <UiInput
                            id="ic-quote"
                            v-model="form.quote"
                            maxlength="200"
                            placeholder="Kosongkan agar dibuatkan AI"
                        />
                    </div>

                    <template v-if="form.mode === 'guided'">
                        <div class="space-y-1.5">
                            <UiLabel for="ic-bg"
                                >Latar Belakang & Masa Kecil *</UiLabel
                            >
                            <UiTextarea
                                id="ic-bg"
                                v-model="form.background"
                                rows="3"
                                maxlength="1500"
                            />
                            <p
                                v-if="form.errors.background"
                                class="text-xs text-red-300"
                            >
                                {{ form.errors.background }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <UiLabel for="ic-turning"
                                >Titik Balik / Masalah Besar</UiLabel
                            >
                            <UiTextarea
                                id="ic-turning"
                                v-model="form.turning"
                                rows="2"
                                maxlength="1000"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <UiLabel for="ic-traits"
                                >Ciri Khas (pisahkan dengan koma)</UiLabel
                            >
                            <UiInput
                                id="ic-traits"
                                v-model="form.traits"
                                maxlength="300"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <UiLabel for="ic-goal"
                                >Tujuan / Peran di Faksi</UiLabel
                            >
                            <UiTextarea
                                id="ic-goal"
                                v-model="form.goal"
                                rows="2"
                                maxlength="800"
                            />
                        </div>
                    </template>
                    <div v-else class="space-y-1.5">
                        <UiLabel for="ic-draft">Draf Cerita Kasar *</UiLabel>
                        <UiTextarea
                            id="ic-draft"
                            v-model="form.draft"
                            rows="10"
                            maxlength="6000"
                        />
                        <p
                            v-if="form.errors.draft"
                            class="text-xs text-red-300"
                        >
                            {{ form.errors.draft }}
                        </p>
                    </div>

                    <UiButton
                        type="submit"
                        class="w-full"
                        :disabled="
                            !available ||
                            form.processing ||
                            quota.remaining === 0
                        "
                    >
                        <Sparkles class="h-4 w-4" aria-hidden="true" />
                        <span>{{
                            form.processing
                                ? 'Menulis cerita…'
                                : 'Generate Cerita'
                        }}</span>
                    </UiButton>
                    <p
                        class="text-center text-xs"
                        :class="
                            quota.remaining ? 'text-gold' : 'text-amber-300'
                        "
                        aria-live="polite"
                    >
                        Sisa kuota: {{ quota.remaining }} dari {{ quota.max }}
                        cerita
                        <template v-if="!quota.remaining">
                            · coba lagi dalam
                            {{
                                quota.resetIn >= 86400
                                    ? Math.ceil(quota.resetIn / 86400) + ' hari'
                                    : quota.resetIn >= 3600
                                      ? Math.ceil(quota.resetIn / 3600) + ' jam'
                                      : Math.ceil(quota.resetIn / 60) + ' menit'
                            }}
                        </template>
                    </p>
                    <p class="text-[11px] text-white/40">
                        Isian diproses oleh layanan AI. Jangan masukkan data
                        pribadi asli (OOC).
                    </p>
                </form>
            </UiCard>

            <UiCard class="flex min-w-0 flex-col p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex gap-2">
                        <button
                            type="button"
                            :class="tabClass(view === 'preview')"
                            @click="view = 'preview'"
                        >
                            Preview
                        </button>
                        <button
                            type="button"
                            :class="tabClass(view === 'markdown')"
                            @click="view = 'markdown'"
                        >
                            Markdown
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <UiButton
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!markdown"
                            @click="copy"
                        >
                            <Copy class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Salin</span>
                        </UiButton>
                        <UiButton
                            v-if="isMember"
                            type="button"
                            size="sm"
                            :disabled="!markdown"
                            @click="applyToProfile"
                        >
                            <UserCheck class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Terapkan ke Profil</span>
                        </UiButton>
                    </div>
                </div>

                <div class="mt-4 min-h-[380px] flex-1" aria-live="polite">
                    <p
                        v-if="form.processing"
                        class="animate-pulse pt-24 text-center text-sm text-gold"
                    >
                        AI sedang menulis, tunggu sebentar…
                    </p>
                    <p
                        v-else-if="!markdown"
                        class="pt-24 text-center text-sm text-white/40"
                    >
                        Hasil cerita muncul di sini.
                    </p>
                    <div
                        v-else-if="view === 'preview'"
                        class="prose-cartel prose prose-sm max-w-none leading-relaxed prose-invert"
                        v-html="html"
                    />
                    <UiTextarea
                        v-else
                        v-model="markdown"
                        rows="22"
                        aria-label="Markdown hasil cerita"
                        class="font-mono text-xs"
                    />
                </div>
            </UiCard>
        </div>
    </main>
</template>
