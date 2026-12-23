<script setup lang="ts">
import { ImagePlus } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import ChatlogEditor from '@/components/common/ChatlogEditor.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import SsrpPanel from '@/components/common/SsrpPanel.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload, StoryPanel } from '@/types/content';

defineOptions({ layout: AppLayout });

defineProps<{ seo: SeoMetaPayload }>();

// Everything stays in the browser: the image is a local object URL, never uploaded.
const imageUrl = ref('');
const fileName = ref('ssrp');
const top = ref('');
const bottom = ref('');
const scale = ref(100);

const panel = computed<StoryPanel>(() => ({
    image_url: imageUrl.value,
    text: top.value,
    text_bottom: bottom.value,
    chat_scale: scale.value,
}));

function useImage(file: File) {
    if (imageUrl.value) URL.revokeObjectURL(imageUrl.value);
    imageUrl.value = URL.createObjectURL(file);
    fileName.value = `${file.name.replace(/\.[^.]+$/, '')}-ssrp`;
}

function pick(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (file) useImage(file);
}

// Ctrl+V of a copied screenshot; pasting plain text into the chat fields still works as usual.
function paste(event: ClipboardEvent) {
    const file = [...(event.clipboardData?.files ?? [])].find((f) =>
        f.type.startsWith('image/'),
    );
    if (!file) return;
    event.preventDefault();
    useImage(file);
}

onMounted(() => window.addEventListener('paste', paste));

onBeforeUnmount(() => {
    window.removeEventListener('paste', paste);
    if (imageUrl.value) URL.revokeObjectURL(imageUrl.value);
});
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-4xl px-4 py-12 sm:px-6">
        <div v-reveal>
            <p class="text-[10px] tracking-[.3em] text-gold uppercase">
                Alat Roleplay
            </p>
            <h1
                class="mt-1 font-heading text-4xl font-bold text-cream uppercase sm:text-6xl"
            >
                SSRP <span class="text-gold">Maker.</span>
            </h1>
            <p class="mt-2 text-sm text-white/55">
                Pilih atau tempel (Ctrl+V) screenshot, tulis chat, lalu unduh
                PNG. Gambar tidak di-upload ke mana pun dan hilang saat halaman
                ditutup.
            </p>
        </div>

        <label
            class="mt-8 flex cursor-pointer items-center justify-center gap-2 border border-dashed border-white/20 px-4 py-5 text-[11px] tracking-[.18em] text-white/65 uppercase transition focus-within:border-gold hover:border-gold hover:text-gold"
        >
            <ImagePlus class="h-4 w-4" aria-hidden="true" />
            {{ imageUrl ? 'Ganti gambar' : 'Pilih gambar' }}
            <input
                type="file"
                accept="image/*"
                class="sr-only"
                @change="pick"
            />
        </label>

        <SsrpPanel
            v-if="imageUrl"
            :panel="panel"
            alt="Pratinjau SSRP"
            loading="eager"
            :download-name="fileName"
            class="mt-6"
        />

        <div class="mt-6 flex items-center gap-2.5">
            <label
                for="maker-scale"
                class="text-[10px] tracking-wider whitespace-nowrap text-white/50 uppercase"
            >
                Ukuran chat
                <span class="text-gold tabular-nums">{{ scale }}%</span>
            </label>
            <input
                id="maker-scale"
                v-model.number="scale"
                type="range"
                min="50"
                max="130"
                step="10"
                class="w-36 cursor-pointer accent-gold"
            />
        </div>

        <ChatlogEditor
            id="maker-chat"
            v-model:top="top"
            v-model:bottom="bottom"
            class="mt-4"
        />
    </main>
</template>
