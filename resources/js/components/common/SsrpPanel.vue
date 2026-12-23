<script setup lang="ts">
import { Download, Loader2 } from 'lucide-vue-next';
import { ref } from 'vue';
import ChatLineText from '@/components/common/ChatLineText.vue';
import { useToast } from '@/composables/useToast';
import type { StoryPanel } from '@/types/content';
import { parseChatlog } from '@/utils/chatlog';
import { exportPanelPng } from '@/utils/ssrpExport';

// Shared by the public story page and the admin preview, so both look the same.
const props = withDefaults(
    defineProps<{
        panel: StoryPanel;
        alt: string;
        loading?: 'lazy' | 'eager';
        /** Shows a "PNG" button that downloads the panel with its chat drawn in. */
        downloadName?: string;
    }>(),
    { loading: 'lazy', downloadName: undefined },
);

const toast = useToast();
const exporting = ref(false);

async function download() {
    if (!props.downloadName) return;
    exporting.value = true;
    try {
        await exportPanelPng(props.panel, props.downloadName);
    } catch (err) {
        toast.error(
            err instanceof Error ? err.message : 'Gagal mengekspor gambar.',
        );
    } finally {
        exporting.value = false;
    }
}

// Chat text grows with the image width. The floor (8px at 100%) follows the slider too,
// so every step shows on phones as well; below 100% small text is the admin's choice.
const chatFont = (scale = 100) => {
    const s = scale / 100;
    const floor = (8 * s).toFixed(1);
    return `clamp(${floor}px, ${(1.5 * s).toFixed(3)}cqw, ${Math.round(14 * s)}px)`;
};
</script>

<template>
    <div>
        <figure class="@container relative border border-white/10 bg-surface">
            <img
                :src="panel.image_url"
                :alt="alt"
                :loading="loading"
                class="h-auto w-full"
            />
            <!-- In-game chat look: left-aligned over the screenshot, wrapped at half the width like SA-MP, outlined for any background. -->
            <figcaption
                v-for="(text, place) in {
                    top: panel.text,
                    bottom: panel.text_bottom,
                }"
                v-show="text"
                :key="place"
                :style="{ fontSize: chatFont(props.panel.chat_scale) }"
                :class="[
                    'absolute left-0 w-1/2 px-[1.5cqw] leading-tight font-semibold break-words [text-shadow:0_0_2px_#000,1px_1px_1px_#000,-1px_-1px_1px_#000,1px_-1px_1px_#000,-1px_1px_1px_#000]',
                    place === 'top'
                        ? 'top-0 pt-[1.2cqw]'
                        : 'bottom-0 pb-[1.2cqw]',
                ]"
            >
                <ChatLineText
                    v-for="(line, j) in parseChatlog(text ?? '')"
                    :key="j"
                    :line="line"
                />
            </figcaption>
        </figure>
        <div v-if="downloadName" class="mt-1.5 flex justify-end">
            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 px-1 py-1 text-[10px] tracking-[.2em] text-white/50 uppercase transition hover:text-gold disabled:opacity-50"
                :disabled="exporting"
                @click="download"
            >
                <Loader2
                    v-if="exporting"
                    class="h-3.5 w-3.5 animate-spin"
                    aria-hidden="true"
                />
                <Download v-else class="h-3.5 w-3.5" aria-hidden="true" />
                Unduh PNG
            </button>
        </div>
    </div>
</template>
