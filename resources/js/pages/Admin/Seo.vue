<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Globe, RotateCcw, Save, Share2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import { update as updateSiteContent } from '@/actions/App/Http/Controllers/Admin/ContentController';
import ImageInput from '@/components/admin/ImageInput.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect, { type SelectOption } from '@/components/ui/UiSelect.vue';
import UiSwitch from '@/components/ui/UiSwitch.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SeoMetaPayload, SiteContent } from '@/types/content';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    seoSettings: SiteContent['seo'];
    defaultSeo: SiteContent['seo'];
    seo: SeoMetaPayload;
}>();

function clonePlain<T>(value: T): T {
    return JSON.parse(JSON.stringify(value)) as T;
}

const toast = useToast();
const seoForm = useForm<SiteContent['seo']>(clonePlain(props.seoSettings));
const canonicalPlaceholder = 'https://domain-anda.com';

watch(
    () => props.seoSettings,
    (val) => {
        Object.assign(seoForm, clonePlain(val));
    },
    { deep: true },
);

const twitterCardOptions: SelectOption[] = [
    {
        value: 'summary_large_image',
        label: 'Summary Large Image',
        description: 'Gambar besar 1200×630 di atas judul (direkomendasikan)',
    },
    {
        value: 'summary',
        label: 'Summary (Thumbnail Kecil)',
        description: 'Thumbnail kotak kecil di samping judul',
    },
];

const metaDescLength = computed(() => seoForm.metaDescription.trim().length);
const previewDomain = computed(() => {
    try {
        return new URL(seoForm.canonicalBaseUrl || window.location.origin)
            .hostname;
    } catch {
        return 'localhost';
    }
});

function resetDefaults() {
    Object.assign(seoForm, clonePlain(props.defaultSeo));
    toast.show(
        'Pengaturan SEO & Open Graph dikembalikan ke default (klik Simpan untuk menerapkan).',
        'info',
    );
}

function handleSave() {
    seoForm
        .transform((data) => ({ seo: clonePlain(data) }))
        .put(updateSiteContent.url(), {
            preserveScroll: true,
            onError: (errors) => {
                const firstErr = Object.values(errors)[0];
                toast.error(firstErr || 'Gagal menyimpan pengaturan SEO.');
            },
        });
}
</script>

<template>
    <div>
        <SeoHead :seo="seo" />

        <form class="min-w-0 space-y-6" @submit.prevent="handleSave">
            <!-- Top Action Bar -->
            <UiCard
                class="flex flex-col justify-between gap-4 overflow-hidden p-4 sm:flex-row sm:items-center"
            >
                <div class="min-w-0">
                    <p
                        class="text-xs font-semibold tracking-wider text-gold uppercase"
                    >
                        Search Engine &amp; Social Media Sharing
                    </p>
                    <p class="mt-0.5 text-xs break-words text-white/50">
                        Atur meta tag Google dan preview link saat dibagikan ke
                        Discord, WhatsApp, Facebook, &amp; X.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <UiButton
                        variant="outline"
                        size="sm"
                        @click="resetDefaults"
                    >
                        <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Reset Default</span>
                    </UiButton>

                    <UiButton
                        type="submit"
                        size="sm"
                        :disabled="seoForm.processing"
                    >
                        <Save class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{
                            seoForm.processing ? 'Menyimpan...' : 'Simpan SEO'
                        }}</span>
                    </UiButton>
                </div>
            </UiCard>

            <div class="grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column -->
                <div class="min-w-0 space-y-6 lg:col-span-7">
                    <UiCard class="space-y-5 overflow-hidden p-4 sm:p-6">
                        <div
                            class="flex min-w-0 items-center gap-2 border-b border-white/10 pb-3"
                        >
                            <Globe
                                class="h-4 w-4 shrink-0 text-gold"
                                aria-hidden="true"
                            />
                            <h2
                                class="font-heading text-xl break-words text-gold uppercase sm:text-2xl"
                            >
                                Meta SEO (Google &amp; Search Engine)
                            </h2>
                        </div>

                        <div>
                            <UiLabel for="seo-site-title"
                                >Judul SEO Halaman Utama
                                (&lt;title&gt;)</UiLabel
                            >
                            <UiInput
                                id="seo-site-title"
                                v-model="seoForm.siteTitle"
                                type="text"
                                placeholder="The Brandall's 94th — TB94 | Vice Side"
                            />
                        </div>

                        <div>
                            <div
                                class="mb-1.5 flex items-center justify-between"
                            >
                                <UiLabel for="seo-meta-desc" class="mb-0"
                                    >Meta Description</UiLabel
                                >
                                <span
                                    :class="[
                                        'text-[10px]',
                                        metaDescLength > 160
                                            ? 'text-amber-400'
                                            : 'text-white/45',
                                    ]"
                                >
                                    {{ metaDescLength }} / 160 karakter
                                </span>
                            </div>
                            <UiTextarea
                                id="seo-meta-desc"
                                v-model="seoForm.metaDescription"
                                rows="3"
                                placeholder="Deskripsi singkat tentang The Brandall's 94th..."
                            />
                        </div>

                        <div>
                            <UiLabel for="seo-keywords"
                                >Meta Keywords (pisahkan dengan koma)</UiLabel
                            >
                            <UiInput
                                id="seo-keywords"
                                v-model="seoForm.keywords"
                                type="text"
                                placeholder="The Brandall's 94th, TB94, GTA SAMP Roleplay, Vice Side"
                            />
                        </div>

                        <div>
                            <UiLabel for="seo-canonical"
                                >Base URL Website (Canonical &amp;
                                og:url)</UiLabel
                            >
                            <UiInput
                                id="seo-canonical"
                                v-model="seoForm.canonicalBaseUrl"
                                type="url"
                                :placeholder="canonicalPlaceholder"
                            />
                            <p class="mt-1.5 text-[10px] text-white/40">
                                Dipakai untuk membentuk URL absolut gambar Open
                                Graph agar dibaca crawler sosial media.
                            </p>
                        </div>

                        <div
                            class="flex min-w-0 items-center justify-between gap-4 rounded-md border border-white/10 bg-dark/50 px-3.5 py-3"
                        >
                            <div class="min-w-0">
                                <p
                                    class="text-xs font-medium break-words text-cream"
                                >
                                    Izinkan Mesin Pencari Mengindeks Web
                                </p>
                                <p
                                    class="text-[11px] break-words text-white/45"
                                >
                                    Aktif = <code>index, follow</code> ·
                                    Nonaktif =
                                    <code>noindex, nofollow</code>
                                </p>
                            </div>
                            <UiSwitch v-model="seoForm.robotsIndex" />
                        </div>
                    </UiCard>

                    <UiCard class="space-y-5 overflow-hidden p-4 sm:p-6">
                        <div
                            class="flex min-w-0 items-center gap-2 border-b border-white/10 pb-3"
                        >
                            <Share2
                                class="h-4 w-4 shrink-0 text-gold"
                                aria-hidden="true"
                            />
                            <h2
                                class="font-heading text-xl break-words text-gold uppercase sm:text-2xl"
                            >
                                Open Graph &amp; Social Media Card
                            </h2>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <UiLabel for="og-site-name"
                                    >Nama Situs (og:site_name)</UiLabel
                                >
                                <UiInput
                                    id="og-site-name"
                                    v-model="seoForm.ogSiteName"
                                    type="text"
                                />
                            </div>

                            <div>
                                <UiLabel for="og-twitter-card"
                                    >Tipe Twitter / X Card</UiLabel
                                >
                                <UiSelect
                                    id="og-twitter-card"
                                    :model-value="seoForm.twitterCard"
                                    :options="twitterCardOptions"
                                    @update:model-value="
                                        (v) =>
                                            (seoForm.twitterCard = v as
                                                | 'summary_large_image'
                                                | 'summary')
                                    "
                                />
                            </div>
                        </div>

                        <div>
                            <UiLabel for="og-title"
                                >Open Graph Title (og:title)</UiLabel
                            >
                            <UiInput
                                id="og-title"
                                v-model="seoForm.ogTitle"
                                type="text"
                            />
                        </div>

                        <div>
                            <UiLabel for="og-desc"
                                >Open Graph Description
                                (og:description)</UiLabel
                            >
                            <UiTextarea
                                id="og-desc"
                                v-model="seoForm.ogDescription"
                                rows="3"
                            />
                        </div>

                        <div class="border-t border-white/10 pt-2">
                            <ImageInput
                                id="og-image-input"
                                v-model="seoForm.ogImageUrl"
                                label="Media Image Open Graph (Wajib < 200 KB · JPG/PNG)"
                                preset="opengraph"
                            />
                        </div>
                    </UiCard>
                </div>

                <!-- Right Column: Live Preview -->
                <div class="min-w-0 space-y-4 lg:col-span-5">
                    <UiCard
                        class="space-y-4 overflow-hidden p-4 sm:p-6 lg:sticky lg:top-8"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-3"
                        >
                            <p
                                class="text-xs font-bold tracking-widest text-gold uppercase"
                            >
                                Preview Share Link
                            </p>
                            <UiBadge variant="gold"
                                >WhatsApp / Discord / X</UiBadge
                            >
                        </div>

                        <div
                            class="min-w-0 overflow-hidden rounded-lg border border-white/15 bg-[#1E1F22] shadow-xl"
                        >
                            <div
                                class="relative aspect-[1.91/1] overflow-hidden border-b border-white/10 bg-dark"
                            >
                                <img
                                    v-if="seoForm.ogImageUrl"
                                    :src="seoForm.ogImageUrl"
                                    alt="Open Graph Preview"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-xs text-white/35"
                                >
                                    Belum ada gambar Open Graph
                                </div>
                            </div>

                            <div class="min-w-0 space-y-1.5 p-4">
                                <p
                                    class="text-[10px] tracking-wider break-words text-white/45 uppercase"
                                >
                                    {{ previewDomain }} ·
                                    {{ seoForm.ogSiteName }}
                                </p>
                                <p
                                    class="line-clamp-2 text-sm font-semibold break-words text-cream"
                                >
                                    {{ seoForm.ogTitle || seoForm.siteTitle }}
                                </p>
                                <p
                                    class="line-clamp-3 text-xs leading-relaxed break-words text-white/60"
                                >
                                    {{
                                        seoForm.ogDescription ||
                                        seoForm.metaDescription
                                    }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="space-y-1.5 rounded-md border border-white/10 bg-dark/60 p-3.5 text-[11px] leading-relaxed text-white/55"
                        >
                            <p
                                class="text-[10px] font-semibold tracking-wider text-gold uppercase"
                            >
                                Catatan Sosial Media:
                            </p>
                            <p>
                                • Upload otomatis dikonversi ke format
                                <strong>JPG (&lt; 200 KB)</strong> agar
                                kompatibel dengan WhatsApp, Discord, Facebook,
                                Telegram, dan X.
                            </p>
                            <p>
                                • Disarankan rasio landscape
                                <strong>1200 × 630 px</strong>.
                            </p>
                        </div>
                    </UiCard>
                </div>
            </div>
        </form>
    </div>
</template>
