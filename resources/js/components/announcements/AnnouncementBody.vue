<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import { renderWhatsAppText } from '@/utils/whatsappText';

defineProps<{ body: string; title: string }>();

const content = useTemplateRef<HTMLElement>('content');
const expanded = ref(false);
const isLong = ref(false);
let observer: ResizeObserver | undefined;

// Measured, not guessed from the text length: the same text wraps to more lines on a phone.
onMounted(() => {
    observer = new ResizeObserver(() => {
        const element = content.value;
        if (element && !expanded.value) {
            isLong.value = element.scrollHeight > element.clientHeight + 1;
        }
    });
    if (content.value) observer.observe(content.value);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div class="mt-4">
        <!-- 10.5rem is six lines of leading-7. -->
        <div
            ref="content"
            :class="[
                'text-sm leading-7 break-words whitespace-pre-line text-white/75',
                !expanded && 'max-h-[10.5rem] overflow-hidden',
                !expanded &&
                    isLong &&
                    '[mask-image:linear-gradient(to_bottom,black_60%,transparent)]',
            ]"
            v-html="renderWhatsAppText(body)"
        ></div>
        <button
            v-if="isLong"
            type="button"
            class="mt-3 cursor-pointer text-[10px] tracking-[.2em] text-gold uppercase transition hover:text-cream"
            :aria-expanded="expanded"
            :aria-label="`${expanded ? 'Tutup' : 'Baca selengkapnya'}: ${title}`"
            @click="expanded = !expanded"
        >
            {{ expanded ? 'Tutup' : 'Baca selengkapnya' }}
        </button>
    </div>
</template>
