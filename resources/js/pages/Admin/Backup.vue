<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Download, Upload } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    download,
    restore,
} from '@/actions/App/Http/Controllers/Admin/BackupController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSwitch from '@/components/ui/UiSwitch.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SeoMetaPayload } from '@/types/content';

defineOptions({ layout: AdminLayout });

defineProps<{ seo: SeoMetaPayload }>();

type Preview = {
    sourceBrand: string;
    exportedAt: string;
    counts: Record<string, number>;
};

const tableLabels: Record<string, string> = {
    divisions: 'Divisi',
    ranks: 'Jabatan',
    members: 'Anggota',
    gallery: 'Foto',
    stories: 'Cerita SSRP',
    applications: 'Pelamar',
};

const form = useForm({
    file: null as File | null,
    mode: 'full' as 'full' | 'content-only',
    import_media: true,
});
const preview = ref<Preview | null>(null);
const previewError = ref('');
const confirming = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

/** Reads the file in the browser so the admin sees what it holds before anything is overwritten. */
async function pickFile(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.file = file;
    form.clearErrors();
    preview.value = null;
    previewError.value = '';
    if (!file) return;

    try {
        const json = JSON.parse(await file.text());
        if (json?.schemaVersion !== 1 || !json?.data?.siteContent) {
            previewError.value =
                'Bukan file backup yang dikenali (wajib schemaVersion 1).';
            return;
        }
        preview.value = {
            sourceBrand:
                json.sourceBrand ?? json.data.siteContent.brand?.name ?? '-',
            exportedAt: json.exportedAt ?? '',
            counts: Object.fromEntries(
                Object.keys(tableLabels).map((key) => [
                    key,
                    Array.isArray(json.data[key]) ? json.data[key].length : 0,
                ]),
            ),
        };
    } catch {
        previewError.value = 'File tidak bisa dibaca sebagai JSON.';
    }
}

function submit() {
    form.submit(restore(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            confirming.value = false;
            preview.value = null;
            form.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
        onError: () => (confirming.value = false),
    });
}
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0 space-y-6">
        <UiCard class="flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="max-w-xl">
                <h2 class="text-[11px] tracking-[.2em] text-gold uppercase">
                    Unduh backup
                </h2>
                <p class="mt-2 text-sm text-white/60">
                    Semua konten, divisi, jabatan, anggota, galeri, cerita SSRP,
                    pelamar dan pembukuan kas dalam satu file JSON. Formatnya sama dengan
                    versi Vercel, jadi bisa dipulihkan di kedua situs.
                </p>
            </div>
            <a
                :href="download.url()"
                class="inline-flex items-center gap-2 border border-gold bg-gold px-4 py-2.5 text-[11px] font-bold tracking-[.2em] text-dark uppercase transition hover:bg-transparent hover:text-gold"
            >
                <Download class="h-4 w-4" aria-hidden="true" />
                Unduh JSON
            </a>
        </UiCard>

        <UiCard class="space-y-5 p-5">
            <div>
                <h2 class="text-[11px] tracking-[.2em] text-gold uppercase">
                    Pulihkan dari backup
                </h2>
                <p class="mt-2 text-sm text-white/60">
                    Data yang ada sekarang akan ditimpa. Unduh backup dulu bila
                    ragu.
                </p>
            </div>

            <div class="space-y-2">
                <UiLabel for="backup-file">File backup (.json)</UiLabel>
                <input
                    id="backup-file"
                    ref="fileInput"
                    type="file"
                    accept="application/json,.json"
                    class="block w-full text-sm text-white/70 file:mr-4 file:cursor-pointer file:border file:border-white/15 file:bg-transparent file:px-4 file:py-2 file:text-[11px] file:tracking-wider file:text-white/80 file:uppercase hover:file:border-gold"
                    @change="pickFile"
                />
                <p v-if="previewError" class="text-xs text-red-300">
                    {{ previewError }}
                </p>
                <p v-if="form.errors.file" class="text-xs text-red-300">
                    {{ form.errors.file }}
                </p>
            </div>

            <div v-if="preview" class="space-y-5">
                <div class="border border-white/10 bg-dark/40 p-4 text-sm">
                    <p>
                        Sumber:
                        <span class="text-gold">{{ preview.sourceBrand }}</span>
                        <span v-if="preview.exportedAt" class="text-white/45">
                            ·
                            {{
                                new Date(preview.exportedAt).toLocaleString(
                                    'id-ID',
                                )
                            }}
                        </span>
                    </p>
                    <dl class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-6">
                        <div v-for="(label, key) in tableLabels" :key="key">
                            <dt
                                class="text-[10px] tracking-wider text-white/45 uppercase"
                            >
                                {{ label }}
                            </dt>
                            <dd class="font-heading text-xl">
                                {{ preview.counts[key] }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <fieldset class="grid gap-3 sm:grid-cols-2">
                    <legend class="sr-only">Mode restore</legend>
                    <label
                        v-for="option in [
                            {
                                value: 'full',
                                title: 'Semua data',
                                text: 'Konten situs dan seluruh tabel diganti isi backup.',
                            },
                            {
                                value: 'content-only',
                                title: 'Konten situs saja',
                                text: 'Teks, gambar dan tema. Anggota dan data lain tidak disentuh.',
                            },
                        ] as const"
                        :key="option.value"
                        :class="[
                            'cursor-pointer border p-4 transition',
                            form.mode === option.value
                                ? 'border-gold bg-gold/10'
                                : 'border-white/10 hover:border-white/30',
                        ]"
                    >
                        <input
                            v-model="form.mode"
                            type="radio"
                            name="mode"
                            :value="option.value"
                            class="sr-only"
                        />
                        <span class="block text-sm text-cream">{{
                            option.title
                        }}</span>
                        <span class="mt-1 block text-xs text-white/50">{{
                            option.text
                        }}</span>
                    </label>
                </fieldset>

                <div class="flex items-center gap-3">
                    <UiSwitch id="import-media" v-model="form.import_media" />
                    <UiLabel for="import-media" class="normal-case">
                        Salin gambar dari Vercel Blob ke server ini
                    </UiLabel>
                </div>

                <UiButton
                    :disabled="form.processing"
                    @click="confirming = true"
                >
                    <Upload class="h-4 w-4" aria-hidden="true" />
                    <span>Pulihkan</span>
                </UiButton>
            </div>
        </UiCard>

        <UiDialog
            :open="confirming"
            title="Timpa data sekarang?"
            :description="
                form.mode === 'full'
                    ? 'Semua konten dan tabel akan diganti isi backup. Tindakan ini tidak bisa dibatalkan.'
                    : 'Konten situs akan diganti isi backup.'
            "
            @update:open="(v) => !form.processing && (confirming = v)"
        >
            <p v-if="form.import_media" class="text-sm text-white/60">
                Menyalin gambar bisa memakan waktu hingga beberapa menit.
            </p>
            <div class="mt-6 flex justify-end gap-3">
                <UiButton
                    variant="outline"
                    :disabled="form.processing"
                    @click="confirming = false"
                >
                    Batal
                </UiButton>
                <UiButton :disabled="form.processing" @click="submit">
                    {{ form.processing ? 'Memulihkan…' : 'Ya, pulihkan' }}
                </UiButton>
            </div>
        </UiDialog>
    </div>
</template>
