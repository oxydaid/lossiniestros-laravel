<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ImagePlus, Link2, Loader2, Trash2, Upload } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { store as storeMedia } from '@/actions/App/Http/Controllers/Admin/MediaUploadController';
import UiButton from '@/components/ui/UiButton.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import { useToast } from '@/composables/useToast';
import {
    prepareImageForUpload,
    type ImageUploadPreset,
} from '@/utils/imageCompress';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        label: string;
        id?: string;
        preset?: ImageUploadPreset;
    }>(),
    {
        id: undefined,
        preset: 'default',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const toast = useToast();
const mode = ref<'upload' | 'url'>('upload');
const compressing = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const uploadHttp = useHttp<
    { image: File | null; preset: ImageUploadPreset },
    { url: string; storage: string }
>({
    image: null,
    preset: props.preset,
});

const isOpenGraph = computed(() => props.preset === 'opengraph');
const acceptAttr = 'image/jpeg,image/png,image/webp,image/avif';
const uploading = computed(() => compressing.value || uploadHttp.processing);

const dragging = ref(false);

function handleFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (file) void processFile(file);
}

function handleDrop(event: DragEvent) {
    dragging.value = false;
    const file = event.dataTransfer?.files?.[0];
    if (!file || uploading.value) return;
    if (!acceptAttr.split(',').includes(file.type)) {
        toast.error('Format harus JPG, PNG, WebP, atau AVIF.');
        return;
    }
    void processFile(file);
}

async function processFile(file: File) {
    compressing.value = true;
    try {
        const prepared = await prepareImageForUpload(file, props.preset);
        uploadHttp.image = prepared.file;
        uploadHttp.preset = props.preset;

        const payload = await uploadHttp.submit(storeMedia(), {
            onError: (errors) => {
                const firstErr = Object.values(errors)[0];
                toast.error(firstErr || 'Gagal mengunggah gambar.');
            },
        });

        if (payload?.url) {
            emit('update:modelValue', payload.url);
            const kb = Math.max(1, Math.round(prepared.compressedBytes / 1024));
            const fmt =
                prepared.contentType === 'image/png'
                    ? 'PNG'
                    : prepared.contentType === 'image/jpeg'
                      ? 'JPG'
                      : 'WebP';
            toast.success(
                `Gambar diunggah ke storage Laravel (${kb} KB ${fmt}).`,
            );
        }
    } catch (err) {
        if (!uploadHttp.hasErrors) {
            toast.error(
                err instanceof Error ? err.message : 'Gagal mengunggah gambar.',
            );
        }
    } finally {
        compressing.value = false;
        uploadHttp.reset();
    }
}

// The old file stays until the form is saved; the server then deletes it if nothing uses it.
function handleClearImage() {
    emit('update:modelValue', '');
}
</script>

<template>
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <UiLabel :for="id" class="mb-0">
                {{ label }}
            </UiLabel>

            <div
                class="inline-flex rounded-md border border-white/15 bg-dark p-0.5 text-[10px] tracking-wider uppercase"
            >
                <button
                    type="button"
                    :class="[
                        'flex cursor-pointer items-center gap-1 rounded-sm px-2.5 py-1 transition',
                        mode === 'upload'
                            ? 'bg-gold font-bold text-dark'
                            : 'text-white/60 hover:text-cream',
                    ]"
                    @click="mode = 'upload'"
                >
                    <Upload class="h-3 w-3" aria-hidden="true" />
                    Upload
                </button>
                <button
                    type="button"
                    :class="[
                        'flex cursor-pointer items-center gap-1 rounded-sm px-2.5 py-1 transition',
                        mode === 'url'
                            ? 'bg-gold font-bold text-dark'
                            : 'text-white/60 hover:text-cream',
                    ]"
                    @click="mode = 'url'"
                >
                    <Link2 class="h-3 w-3" aria-hidden="true" />
                    URL
                </button>
            </div>
        </div>

        <div v-if="mode === 'upload'" class="space-y-2">
            <input
                ref="fileInput"
                type="file"
                :accept="acceptAttr"
                class="hidden"
                @change="handleFileChange"
            />
            <div
                role="button"
                tabindex="0"
                :aria-label="`Pilih atau seret gambar untuk ${label}`"
                :aria-busy="uploading"
                :class="[
                    'group relative flex cursor-pointer items-center justify-center overflow-hidden rounded-lg border-2 border-dashed transition',
                    isOpenGraph ? 'aspect-[1.91/1] max-w-sm' : 'aspect-[4/3] max-w-xs',
                    dragging
                        ? 'border-gold bg-gold/10'
                        : 'border-white/15 bg-dark hover:border-gold/60',
                    uploading && 'pointer-events-none',
                ]"
                @click="fileInput?.click()"
                @keydown.enter.prevent="fileInput?.click()"
                @keydown.space.prevent="fileInput?.click()"
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="handleDrop"
            >
                <img
                    v-if="modelValue"
                    :src="modelValue"
                    :alt="label"
                    class="h-full w-full object-cover"
                />
                <div
                    :class="[
                        'flex flex-col items-center gap-1.5 p-4 text-center text-xs text-white/60',
                        modelValue &&
                            'absolute inset-0 justify-center bg-dark/70 opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100',
                    ]"
                >
                    <ImagePlus class="h-6 w-6 text-gold" aria-hidden="true" />
                    <span class="font-semibold text-cream">
                        {{ modelValue ? 'Ganti gambar' : 'Seret gambar ke sini' }}
                    </span>
                    <span class="text-[10px] text-white/45">
                        atau klik untuk memilih file
                    </span>
                </div>
                <div
                    v-if="uploading"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-dark/80 text-xs text-cream"
                >
                    <Loader2 class="h-5 w-5 animate-spin text-gold" aria-hidden="true" />
                    {{ compressing && !uploadHttp.processing ? 'Mengompres...' : 'Mengunggah...' }}
                </div>
            </div>

            <div v-if="modelValue" class="flex">
                <UiButton
                    variant="outline"
                    size="sm"
                    class="border-red-500/40 text-red-300 hover:border-red-500 hover:bg-red-950/50"
                    :disabled="uploading"
                    @click="handleClearImage"
                >
                    <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Hapus Gambar</span>
                </UiButton>
            </div>
            <p class="text-[10px] leading-relaxed break-words text-white/45">
                <template v-if="isOpenGraph">
                    Otomatis dikonversi ke <strong>JPG &lt; 200 KB</strong>
                    (maks 1200px) agar terbaca di WhatsApp, Discord, Facebook,
                    Telegram &amp; X.
                </template>
                <template v-else>
                    JPG/PNG/WebP/AVIF (konversi WebP &le; 500 KB, gambar lama
                    dibersihkan otomatis setelah disimpan)
                </template>
            </p>
        </div>

        <div v-else class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-start">
            <div
                :class="[
                    'flex shrink-0 items-center justify-center overflow-hidden rounded-md border border-white/10 bg-dark',
                    isOpenGraph
                        ? 'aspect-[1.91/1] w-full max-w-[220px] sm:aspect-auto sm:h-20 sm:w-32'
                        : 'h-20 w-20',
                ]"
            >
                <img
                    v-if="modelValue"
                    :src="modelValue"
                    :alt="label"
                    class="h-full w-full object-cover"
                />
                <span v-else class="text-[9px] text-white/30 uppercase">Kosong</span>
            </div>

            <div class="w-full min-w-0 flex-1">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                        <UiInput
                            :id="id"
                            :model-value="modelValue"
                            type="url"
                            placeholder="https://..."
                            class="h-9 text-xs"
                            @update:model-value="
                                (v: string) => emit('update:modelValue', v)
                            "
                        />
                        <UiButton
                            v-if="modelValue"
                            variant="outline"
                            size="icon"
                            class="shrink-0 border-red-500/40 text-red-300 hover:border-red-500"
                            aria-label="Hapus URL gambar"
                            @click="handleClearImage"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </UiButton>
                    </div>
                    <p class="text-[10px] text-white/40">
                        <template v-if="isOpenGraph">
                            Gunakan URL gambar JPG/PNG (&lt; 200 KB, disarankan
                            1200×630) agar preview sosial media muncul optimal.
                        </template>
                        <template v-else>
                            Tempel URL gambar eksternal atau path hasil upload
                            server (`/storage/uploads/...`).
                        </template>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
