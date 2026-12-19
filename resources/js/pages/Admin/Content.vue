<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, RotateCcw, Save, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { update as updateSiteContent } from '@/actions/App/Http/Controllers/Admin/ContentController';
import ImageInput from '@/components/admin/ImageInput.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiSwitch from '@/components/ui/UiSwitch.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type {
    SeoMetaPayload,
    SiteContent,
    ThemePalette,
} from '@/types/content';
import { applyThemePalette, THEME_PRESETS } from '@/utils/theme';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    siteContent: SiteContent;
    defaultContent: SiteContent;
    seo: SeoMetaPayload;
}>();

function clonePlain<T>(value: T): T {
    return JSON.parse(JSON.stringify(value)) as T;
}

const toast = useToast();
const form = useForm<SiteContent>(clonePlain(props.siteContent));
const discordPlaceholder = 'https://dsc.gg/...';
const whatsappPlaceholder = 'https://wa.me/628...';
const webhookPlaceholder = 'https://discord.com/api/webhooks/...';
const activeSection = ref<
    | 'hero'
    | 'theme'
    | 'identity'
    | 'story'
    | 'command'
    | 'territory'
    | 'join'
    | 'rules'
    | 'links'
    | 'footer'
>('hero');

watch(
    () => props.siteContent,
    (val) => {
        Object.assign(form, clonePlain(val));
    },
    { deep: true },
);

const sections = [
    { id: 'hero', label: 'Navbar & Hero' },
    { id: 'theme', label: 'Tema & Warna' },
    { id: 'identity', label: 'Identity' },
    { id: 'story', label: 'Story & Gambar' },
    { id: 'command', label: 'High Command' },
    { id: 'territory', label: 'Territory' },
    { id: 'join', label: 'Recruitment & Modal' },
    { id: 'rules', label: 'Rules' },
    { id: 'links', label: 'Link Discord & WA' },
    { id: 'footer', label: 'Footer' },
] as const;

const sectionOptions = computed(() =>
    sections.map((s) => ({ value: s.id, label: s.label })),
);

function addRequirement() {
    form.joinModal.requirements.push('Requirement baru');
}

function removeRequirement(index: number) {
    form.joinModal.requirements.splice(index, 1);
}

// Live preview: the admin sees the palette before saving; the next visit restores the saved one.
watch(
    () => ({ ...form.theme }),
    (theme) => applyThemePalette(theme),
);

const themeFields: { key: keyof ThemePalette; label: string }[] = [
    { key: 'dark', label: 'Background Utama' },
    { key: 'surface', label: 'Surface / Kartu' },
    { key: 'surface2', label: 'Surface Sekunder' },
    { key: 'accent', label: 'Aksen Tombol' },
    { key: 'gold', label: 'Warna Utama (Highlight)' },
    { key: 'cream', label: 'Teks Utama' },
    { key: 'muted', label: 'Teks Redup' },
];

function addZone() {
    form.territory.zones.push({ name: 'Zona baru', tag: '', description: '' });
}

function addRuleGroup() {
    form.rules.groups.push({
        title: 'Grup baru',
        tag: '',
        items: ['Poin aturan baru'],
    });
}

function resetToDefault() {
    const currentSeo = clonePlain(form.seo);
    const defaults = clonePlain(props.defaultContent);
    defaults.seo = currentSeo;
    Object.assign(form, defaults);
    toast.show(
        'Form dikembalikan ke template default (klik Simpan untuk menerapkan).',
        'info',
    );
}

function handleSave() {
    form.transform((data) => {
        const { seo: _omitSeo, ...sectionsOnly } = clonePlain(data);
        return sectionsOnly;
    }).put(updateSiteContent.url(), {
        preserveScroll: true,
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            toast.error(firstErr || 'Gagal menyimpan konten.');
        },
    });
}
</script>

<template>
    <div>
        <SeoHead :seo="seo" />

        <form class="space-y-6" @submit.prevent="handleSave">
            <!-- Section Switcher & Save Bar -->
            <UiCard
                class="flex flex-col justify-between gap-4 p-4 lg:flex-row lg:items-center"
            >
                <div class="sm:hidden">
                    <UiLabel for="section-switcher-mobile"
                        >Pilih Bagian Halaman</UiLabel
                    >
                    <UiSelect
                        id="section-switcher-mobile"
                        :model-value="activeSection"
                        :options="sectionOptions"
                        @update:model-value="
                            (v) => (activeSection = v as typeof activeSection)
                        "
                    />
                </div>

                <div class="hidden flex-wrap gap-1.5 sm:flex">
                    <UiButton
                        v-for="sec in sections"
                        :key="sec.id"
                        size="sm"
                        :variant="
                            activeSection === sec.id ? 'default' : 'outline'
                        "
                        @click="activeSection = sec.id"
                    >
                        {{ sec.label }}
                    </UiButton>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <UiButton
                        variant="outline"
                        size="sm"
                        @click="resetToDefault"
                    >
                        <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Reset Default</span>
                    </UiButton>

                    <UiButton
                        type="submit"
                        size="sm"
                        :disabled="form.processing"
                    >
                        <Save class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Perubahan'
                        }}</span>
                    </UiButton>
                </div>
            </UiCard>

            <!-- 1. NAVBAR & HERO -->
            <UiCard v-show="activeSection === 'hero'" class="space-y-6 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Navbar &amp; Hero Section
                    </h2>
                    <p class="mt-1 text-xs text-white/50">
                        Atur logo, identitas brand, teks hero, tombol CTA, dan
                        artwork hero.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <UiLabel>Logo Inisial</UiLabel>
                        <UiInput v-model="form.brand.shortName" type="text" />
                    </div>
                    <div>
                        <UiLabel>Nama Organisasi</UiLabel>
                        <UiInput v-model="form.brand.name" type="text" />
                    </div>
                    <div>
                        <UiLabel>Tagline Brand</UiLabel>
                        <UiInput v-model="form.brand.tagline" type="text" />
                    </div>
                    <div>
                        <UiLabel>Teks Button Join Navbar</UiLabel>
                        <UiInput v-model="form.brand.navJoinText" type="text" />
                    </div>
                </div>

                <div
                    class="grid gap-4 border-t border-white/10 pt-4 sm:grid-cols-3"
                >
                    <div>
                        <UiLabel>Hero Eyebrow</UiLabel>
                        <UiInput v-model="form.hero.eyebrow" type="text" />
                    </div>
                    <div>
                        <UiLabel>Hero Judul Baris 1</UiLabel>
                        <UiInput v-model="form.hero.titleTop" type="text" />
                    </div>
                    <div>
                        <UiLabel>Hero Judul Emas</UiLabel>
                        <UiInput v-model="form.hero.titleAccent" type="text" />
                    </div>
                </div>

                <div>
                    <UiLabel>Hero Subtitle</UiLabel>
                    <UiTextarea v-model="form.hero.subtitle" rows="2" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Button Utama (Teks)</UiLabel>
                        <UiInput
                            v-model="form.hero.primaryBtnText"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Button Utama (Link / #Anchor)</UiLabel>
                        <UiInput
                            v-model="form.hero.primaryBtnHref"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Button Join Hero (Teks)</UiLabel>
                        <UiInput
                            v-model="form.hero.secondaryBtnText"
                            type="text"
                        />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel>Label Bawah Kiri</UiLabel>
                        <UiInput v-model="form.hero.bottomMotif" type="text" />
                    </div>
                    <div>
                        <UiLabel>Kode Bawah Kanan</UiLabel>
                        <UiInput v-model="form.hero.codeLabel" type="text" />
                    </div>
                </div>

                <div
                    class="grid gap-6 border-t border-white/10 pt-4 md:grid-cols-3"
                >
                    <ImageInput
                        id="brand-logo-img"
                        v-model="form.brand.logoUrl"
                        label="Logo Faksi (Navbar & Footer)"
                    />
                    <ImageInput
                        id="hero-char-img"
                        v-model="form.hero.characterImageUrl"
                        label="Gambar Artwork Hero (Kiri)"
                    />
                    <ImageInput
                        id="hero-bg-img"
                        v-model="form.hero.bgImageUrl"
                        label="Gambar Background Hero"
                    />
                </div>
            </UiCard>

            <!-- THEME -->
            <UiCard v-show="activeSection === 'theme'" class="space-y-6 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Tema &amp; Warna
                    </h2>
                    <p class="mt-1 text-xs text-white/50">
                        Perubahan langsung terlihat sebagai preview. Klik Simpan
                        agar dipakai di seluruh website.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <button
                        v-for="preset in THEME_PRESETS"
                        :key="preset.id"
                        type="button"
                        class="cursor-pointer border border-white/10 p-3 text-left transition hover:border-gold"
                        @click="Object.assign(form.theme, preset.palette)"
                    >
                        <span class="flex gap-1">
                            <span
                                v-for="color in Object.values(preset.palette)"
                                :key="color"
                                class="h-5 w-5 border border-white/10"
                                :style="{ background: color }"
                            />
                        </span>
                        <span class="mt-2 block text-sm">{{
                            preset.name
                        }}</span>
                        <span class="block text-[11px] text-white/45">{{
                            preset.description
                        }}</span>
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="field in themeFields" :key="field.key">
                        <UiLabel :for="`theme-${field.key}`">{{
                            field.label
                        }}</UiLabel>
                        <div class="flex items-center gap-2">
                            <input
                                :id="`theme-${field.key}`"
                                :value="form.theme[field.key]"
                                type="color"
                                class="h-9 w-12 shrink-0 cursor-pointer border border-white/15 bg-dark"
                                @input="
                                    form.theme[field.key] = (
                                        $event.target as HTMLInputElement
                                    ).value
                                "
                            />
                            <UiInput
                                v-model="form.theme[field.key]"
                                class="h-9 font-mono text-xs uppercase"
                                :aria-label="`Kode hex ${field.label}`"
                            />
                        </div>
                    </div>
                </div>
            </UiCard>

            <!-- 2. IDENTITY -->
            <UiCard v-show="activeSection === 'identity'" class="space-y-5 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Identity Section
                    </h2>
                    <p class="mt-1 text-xs text-white/50">
                        Profil singkat dan 4 kotak statistik identitas faksi.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <UiLabel>Eyebrow</UiLabel>
                        <UiInput v-model="form.identity.eyebrow" type="text" />
                    </div>
                    <div>
                        <UiLabel>Judul Baris 1</UiLabel>
                        <UiInput
                            v-model="form.identity.titleLine1"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Judul Baris 2</UiLabel>
                        <UiInput
                            v-model="form.identity.titleLine2"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Judul Emas</UiLabel>
                        <UiInput
                            v-model="form.identity.titleAccent"
                            type="text"
                        />
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <UiLabel>Paragraf 1</UiLabel>
                        <UiTextarea
                            v-model="form.identity.paragraph1"
                            rows="4"
                        />
                    </div>
                    <div>
                        <UiLabel>Paragraf 2</UiLabel>
                        <UiTextarea
                            v-model="form.identity.paragraph2"
                            rows="4"
                        />
                    </div>
                </div>

                <div class="border-t border-white/10 pt-4">
                    <UiLabel class="mb-3 text-gold"
                        >4 Info Box Identitas</UiLabel
                    >
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div
                            v-for="(stat, idx) in form.identity.stats"
                            :key="idx"
                            class="space-y-2.5 rounded-md border border-white/10 bg-dark/60 p-3.5"
                        >
                            <UiInput
                                v-model="stat.label"
                                type="text"
                                placeholder="Label"
                                class="h-9 text-xs"
                            />
                            <UiInput
                                v-model="stat.value"
                                type="text"
                                placeholder="Value"
                                class="h-9"
                            />
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-xs text-white/65"
                                    >Warna Emas</span
                                >
                                <UiSwitch v-model="stat.accent" />
                            </div>
                        </div>
                    </div>
                </div>
            </UiCard>

            <!-- 3. STORY -->
            <UiCard v-show="activeSection === 'story'" class="space-y-6 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Our Story Section
                    </h2>
                    <p class="mt-1 text-xs text-white/50">
                        Atur cerita 3 chapter dan foto pendukungnya.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Eyebrow</UiLabel>
                        <UiInput v-model="form.story.eyebrow" type="text" />
                    </div>
                    <div>
                        <UiLabel>Judul Prefix</UiLabel>
                        <UiInput v-model="form.story.titlePrefix" type="text" />
                    </div>
                    <div>
                        <UiLabel>Judul Emas</UiLabel>
                        <UiInput v-model="form.story.titleAccent" type="text" />
                    </div>
                </div>

                <div>
                    <UiLabel>Subtitle Story</UiLabel>
                    <UiInput v-model="form.story.subtitle" type="text" />
                </div>

                <!-- Chapter 1 -->
                <div class="space-y-4 border-t border-white/10 pt-5">
                    <p
                        class="text-xs font-bold tracking-widest text-gold uppercase"
                    >
                        Chapter 01
                    </p>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <UiInput
                            v-model="form.story.chapter1.badge"
                            type="text"
                            placeholder="Badge"
                        />
                        <UiInput
                            v-model="form.story.chapter1.eyebrow"
                            type="text"
                            placeholder="Eyebrow"
                        />
                        <UiInput
                            v-model="form.story.chapter1.titleTop"
                            type="text"
                            placeholder="Judul Atas"
                        />
                        <UiInput
                            v-model="form.story.chapter1.titleAccent"
                            type="text"
                            placeholder="Judul Emas"
                        />
                    </div>
                    <div class="space-y-2.5">
                        <UiTextarea
                            v-for="(_, idx) in form.story.chapter1.paragraphs"
                            :key="idx"
                            v-model="form.story.chapter1.paragraphs[idx]"
                            rows="2"
                        />
                    </div>
                    <ImageInput
                        id="ch1-img"
                        v-model="form.story.chapter1.imageUrl"
                        label="Gambar Chapter 01"
                    />
                </div>

                <!-- Chapter 2 -->
                <div class="space-y-4 border-t border-white/10 pt-5">
                    <p
                        class="text-xs font-bold tracking-widest text-gold uppercase"
                    >
                        Chapter 02
                    </p>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <UiInput
                            v-model="form.story.chapter2.badge"
                            type="text"
                            placeholder="Badge"
                        />
                        <UiInput
                            v-model="form.story.chapter2.eyebrow"
                            type="text"
                            placeholder="Eyebrow"
                        />
                        <UiInput
                            v-model="form.story.chapter2.titleTop"
                            type="text"
                            placeholder="Judul Atas"
                        />
                        <UiInput
                            v-model="form.story.chapter2.titleAccent"
                            type="text"
                            placeholder="Judul Emas"
                        />
                    </div>
                    <div class="space-y-2.5">
                        <UiTextarea
                            v-for="(_, idx) in form.story.chapter2.paragraphs"
                            :key="idx"
                            v-model="form.story.chapter2.paragraphs[idx]"
                            rows="2"
                        />
                    </div>
                    <ImageInput
                        id="ch2-img"
                        v-model="form.story.chapter2.imageUrl"
                        label="Gambar Chapter 02 (Mansion)"
                    />
                </div>

                <!-- Chapter 3 -->
                <div class="space-y-4 border-t border-white/10 pt-5">
                    <p
                        class="text-xs font-bold tracking-widest text-gold uppercase"
                    >
                        Chapter 03
                    </p>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <UiInput
                            v-model="form.story.chapter3.eyebrow"
                            type="text"
                            placeholder="Eyebrow"
                        />
                        <UiInput
                            v-model="form.story.chapter3.titleTop"
                            type="text"
                            placeholder="Judul Atas"
                        />
                        <UiInput
                            v-model="form.story.chapter3.titleAccent"
                            type="text"
                            placeholder="Judul Emas"
                        />
                    </div>
                    <div class="space-y-2.5">
                        <UiTextarea
                            v-for="(_, idx) in form.story.chapter3.paragraphs"
                            :key="idx"
                            v-model="form.story.chapter3.paragraphs[idx]"
                            rows="2"
                        />
                    </div>
                    <div>
                        <UiLabel>Quote</UiLabel>
                        <UiInput
                            v-model="form.story.chapter3.quote"
                            type="text"
                        />
                    </div>
                </div>
            </UiCard>

            <!-- 4. HIGH COMMAND HEADER -->
            <UiCard v-show="activeSection === 'command'" class="space-y-5 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        High Command Section
                    </h2>
                    <p class="mt-1 text-xs text-white/55">
                        Kartu 4 pimpinan diambil otomatis dari menu
                        <strong>Manajemen Anggota</strong> yang ditandai sebagai
                        <em>High Command</em>.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Eyebrow</UiLabel>
                        <UiInput v-model="form.command.eyebrow" type="text" />
                    </div>
                    <div>
                        <UiLabel>Judul Prefix</UiLabel>
                        <UiInput
                            v-model="form.command.titlePrefix"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Judul Emas</UiLabel>
                        <UiInput
                            v-model="form.command.titleAccent"
                            type="text"
                        />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel>Subtitle</UiLabel>
                        <UiInput v-model="form.command.subtitle" type="text" />
                    </div>
                    <div>
                        <UiLabel>Teks Button Lihat Semua Anggota</UiLabel>
                        <UiInput
                            v-model="form.command.viewAllBtnText"
                            type="text"
                        />
                    </div>
                </div>

                <div>
                    <UiLabel>Catatan Bawah</UiLabel>
                    <UiInput v-model="form.command.footnote" type="text" />
                </div>
            </UiCard>

            <!-- 5. TERRITORY -->
            <UiCard
                v-show="activeSection === 'territory'"
                class="space-y-5 p-6"
            >
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Territory Section
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Eyebrow</UiLabel>
                        <UiInput v-model="form.territory.eyebrow" type="text" />
                    </div>
                    <div>
                        <UiLabel>Judul Atas</UiLabel>
                        <UiInput
                            v-model="form.territory.titleTop"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Judul Emas</UiLabel>
                        <UiInput
                            v-model="form.territory.titleAccent"
                            type="text"
                        />
                    </div>
                </div>

                <div>
                    <UiLabel>Deskripsi Territory</UiLabel>
                    <UiTextarea v-model="form.territory.description" rows="2" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel>Badge Status</UiLabel>
                        <UiInput
                            v-model="form.territory.badgeText"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Watermark Teks Outline</UiLabel>
                        <UiInput
                            v-model="form.territory.watermark"
                            type="text"
                        />
                    </div>
                </div>

                <ImageInput
                    id="territory-bg-img"
                    v-model="form.territory.bgImageUrl"
                    label="Gambar Background Territory"
                />

                <div class="space-y-3 border-t border-white/10 pt-5">
                    <div class="flex items-center justify-between gap-3">
                        <UiLabel class="mb-0">Zona Wilayah</UiLabel>
                        <UiButton variant="outline" size="sm" @click="addZone">
                            <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Tambah Zona</span>
                        </UiButton>
                    </div>
                    <div
                        v-for="(zone, idx) in form.territory.zones"
                        :key="idx"
                        class="grid gap-2 border border-white/10 p-3 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <UiInput
                            v-model="zone.name"
                            placeholder="Nama zona"
                            aria-label="Nama zona"
                        />
                        <UiInput
                            v-model="zone.tag"
                            placeholder="Tag"
                            aria-label="Tag zona"
                        />
                        <UiButton
                            variant="outline"
                            size="icon"
                            class="border-red-500/40 text-red-300"
                            aria-label="Hapus zona"
                            @click="form.territory.zones.splice(idx, 1)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </UiButton>
                        <UiTextarea
                            v-model="zone.description"
                            rows="2"
                            class="sm:col-span-3"
                            aria-label="Deskripsi zona"
                        />
                    </div>
                </div>
            </UiCard>

            <!-- 6. RECRUITMENT & JOIN MODAL -->
            <UiCard v-show="activeSection === 'join'" class="space-y-6 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Recruitment &amp; Join Modal (Requirements + Discord/WA)
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Eyebrow</UiLabel>
                        <UiInput
                            v-model="form.recruitment.eyebrow"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Judul Atas</UiLabel>
                        <UiInput
                            v-model="form.recruitment.titleTop"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Judul Emas</UiLabel>
                        <UiInput
                            v-model="form.recruitment.titleAccent"
                            type="text"
                        />
                    </div>
                </div>

                <div>
                    <UiLabel>Deskripsi Recruitment</UiLabel>
                    <UiTextarea
                        v-model="form.recruitment.description"
                        rows="2"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel>Teks Button CTA Join</UiLabel>
                        <UiInput
                            v-model="form.recruitment.ctaText"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>Teks Kecil Bawah Button</UiLabel>
                        <UiInput
                            v-model="form.recruitment.helperText"
                            type="text"
                        />
                    </div>
                </div>

                <div class="space-y-4 border-t border-white/10 pt-5">
                    <p
                        class="text-xs font-bold tracking-widest text-gold uppercase"
                    >
                        Isi Modal Join
                    </p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <UiLabel>Judul Modal</UiLabel>
                            <UiInput
                                v-model="form.joinModal.title"
                                type="text"
                            />
                        </div>
                        <div>
                            <UiLabel>Subtitle Modal</UiLabel>
                            <UiInput
                                v-model="form.joinModal.subtitle"
                                type="text"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <UiLabel>Label Button Discord</UiLabel>
                            <UiInput
                                v-model="form.joinModal.discordLabel"
                                type="text"
                            />
                        </div>
                        <div>
                            <UiLabel>URL Discord</UiLabel>
                            <UiInput
                                v-model="form.joinModal.discordUrl"
                                type="url"
                            />
                        </div>
                        <div>
                            <UiLabel>Label Button WhatsApp</UiLabel>
                            <UiInput
                                v-model="form.joinModal.whatsappLabel"
                                type="text"
                            />
                        </div>
                        <div>
                            <UiLabel>URL WhatsApp</UiLabel>
                            <UiInput
                                v-model="form.joinModal.whatsappUrl"
                                type="url"
                            />
                        </div>
                    </div>

                    <div class="pt-2">
                        <div class="mb-3 flex items-center justify-between">
                            <UiLabel class="mb-0">Daftar Requirements</UiLabel>
                            <UiButton
                                variant="outline"
                                size="sm"
                                @click="addRequirement"
                            >
                                <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Tambah Syarat</span>
                            </UiButton>
                        </div>

                        <div class="space-y-2">
                            <div
                                v-for="(_, idx) in form.joinModal.requirements"
                                :key="idx"
                                class="flex items-center gap-2"
                            >
                                <UiInput
                                    v-model="form.joinModal.requirements[idx]"
                                    type="text"
                                    class="h-9 text-xs"
                                />
                                <UiButton
                                    variant="outline"
                                    size="icon"
                                    class="shrink-0 text-red-400 hover:border-red-500 hover:text-red-300"
                                    aria-label="Hapus requirement"
                                    @click="removeRequirement(idx)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </UiButton>
                            </div>
                        </div>
                    </div>
                </div>
            </UiCard>

            <!-- RULES -->
            <UiCard v-show="activeSection === 'rules'" class="space-y-6 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Halaman Rules
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Eyebrow</UiLabel>
                        <UiInput v-model="form.rules.eyebrow" />
                    </div>
                    <div>
                        <UiLabel>Judul Atas</UiLabel>
                        <UiInput v-model="form.rules.titleTop" />
                    </div>
                    <div>
                        <UiLabel>Judul Aksen</UiLabel>
                        <UiInput v-model="form.rules.titleAccent" />
                    </div>
                </div>
                <div>
                    <UiLabel>Subtitle</UiLabel>
                    <UiTextarea v-model="form.rules.subtitle" rows="2" />
                </div>

                <div
                    v-for="(group, gIdx) in form.rules.groups"
                    :key="gIdx"
                    class="space-y-3 border border-white/10 p-4"
                >
                    <div class="grid gap-2 sm:grid-cols-[1fr_12rem_auto]">
                        <UiInput
                            v-model="group.title"
                            aria-label="Judul grup"
                        />
                        <UiInput
                            v-model="group.tag"
                            placeholder="Tag"
                            aria-label="Tag grup"
                        />
                        <UiButton
                            variant="outline"
                            size="icon"
                            class="border-red-500/40 text-red-300"
                            aria-label="Hapus grup"
                            @click="form.rules.groups.splice(gIdx, 1)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </UiButton>
                    </div>
                    <div
                        v-for="(item, iIdx) in group.items"
                        :key="iIdx"
                        class="flex gap-2"
                    >
                        <UiInput
                            v-model="group.items[iIdx]"
                            :aria-label="`Poin ${iIdx + 1}`"
                        />
                        <UiButton
                            variant="outline"
                            size="icon"
                            class="shrink-0 border-red-500/40 text-red-300"
                            aria-label="Hapus poin"
                            @click="group.items.splice(iIdx, 1)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </UiButton>
                    </div>
                    <UiButton
                        variant="outline"
                        size="sm"
                        @click="group.items.push('')"
                    >
                        <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Tambah Poin</span>
                    </UiButton>
                </div>

                <UiButton
                    variant="outline"
                    class="w-full"
                    @click="addRuleGroup"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Tambah Grup Rules</span>
                </UiButton>
            </UiCard>

            <!-- 7. LINK DISCORD & WHATSAPP -->
            <UiCard v-show="activeSection === 'links'" class="space-y-6 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Link Discord &amp; WhatsApp
                    </h2>
                    <p class="mt-1 text-xs text-white/50">
                        Atur seluruh link undangan Discord &amp; WhatsApp yang
                        tampil di tombol Join Modal dan Footer.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel>Label Button Discord (Join Modal)</UiLabel>
                        <UiInput
                            v-model="form.joinModal.discordLabel"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>URL Discord (Join Modal)</UiLabel>
                        <UiInput
                            v-model="form.joinModal.discordUrl"
                            type="url"
                            :placeholder="discordPlaceholder"
                        />
                    </div>
                    <div>
                        <UiLabel>Label Button WhatsApp (Join Modal)</UiLabel>
                        <UiInput
                            v-model="form.joinModal.whatsappLabel"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>URL WhatsApp (Join Modal)</UiLabel>
                        <UiInput
                            v-model="form.joinModal.whatsappUrl"
                            type="url"
                            :placeholder="whatsappPlaceholder"
                        />
                    </div>
                </div>

                <div class="border-t border-white/10 pt-5">
                    <UiLabel for="discord-webhook">
                        Webhook Discord Notifikasi Pelamar (rahasia)
                    </UiLabel>
                    <UiInput
                        id="discord-webhook"
                        v-model="form.joinModal.discordWebhookUrl"
                        type="url"
                        :placeholder="webhookPlaceholder"
                    />
                    <p class="mt-1 text-[10px] text-white/40">
                        Hanya disimpan di server, tidak pernah dikirim ke
                        pengunjung. Notifikasi diulang otomatis bila Discord
                        sedang gangguan.
                    </p>
                </div>

                <div class="border-t border-white/10 pt-5">
                    <UiLabel for="leave-webhook">
                        Webhook Discord Form Perizinan (rahasia)
                    </UiLabel>
                    <UiInput
                        id="leave-webhook"
                        v-model="form.leave.discordWebhookUrl"
                        type="url"
                        :placeholder="webhookPlaceholder"
                    />
                    <p class="mt-1 text-[10px] text-white/40">
                        Channel terpisah dari pelamar. Selama kosong, anggota
                        tidak bisa mengirim izin.
                    </p>
                </div>

                <div
                    class="grid gap-4 border-t border-white/10 pt-5 sm:grid-cols-2"
                >
                    <div>
                        <UiLabel>Label Link Discord (Footer)</UiLabel>
                        <UiInput
                            v-model="form.footer.discordLabel"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>URL Link Discord (Footer)</UiLabel>
                        <UiInput
                            v-model="form.footer.discordUrl"
                            type="url"
                            :placeholder="discordPlaceholder"
                        />
                    </div>
                </div>
            </UiCard>

            <!-- 8. FOOTER -->
            <UiCard v-show="activeSection === 'footer'" class="space-y-5 p-6">
                <div class="border-b border-white/10 pb-3">
                    <h2 class="font-heading text-2xl text-gold uppercase">
                        Footer Section
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <UiLabel>Copyright</UiLabel>
                        <UiInput v-model="form.footer.copyright" type="text" />
                    </div>
                    <div>
                        <UiLabel>Subtext</UiLabel>
                        <UiInput v-model="form.footer.subtext" type="text" />
                    </div>
                    <div>
                        <UiLabel>Motto</UiLabel>
                        <UiInput v-model="form.footer.motto" type="text" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel>Label Link Discord Footer</UiLabel>
                        <UiInput
                            v-model="form.footer.discordLabel"
                            type="text"
                        />
                    </div>
                    <div>
                        <UiLabel>URL Link Discord Footer</UiLabel>
                        <UiInput v-model="form.footer.discordUrl" type="url" />
                    </div>
                </div>
            </UiCard>
        </form>
    </div>
</template>
