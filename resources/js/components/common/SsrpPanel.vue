<script setup lang="ts">
import ChatLineText from '@/components/common/ChatLineText.vue';
import type { StoryPanel } from '@/types/content';
import { parseChatlog } from '@/utils/chatlog';

// Shared by the public story page and the admin preview, so both look the same.
withDefaults(
    defineProps<{
        panel: StoryPanel;
        alt: string;
        loading?: 'lazy' | 'eager';
    }>(),
    { loading: 'lazy' },
);

// Chat text grows with the image width; the px floor keeps it readable on phones.
const chatSize = {
    sm: 'text-[clamp(8px,1.25cqw,12px)]',
    md: 'text-[clamp(8px,1.5cqw,14px)]',
    lg: 'text-[clamp(9px,1.85cqw,17px)]',
} as const;
</script>

<template>
    <figure class="@container relative border border-white/10 bg-surface">
        <img
            :src="panel.image_url"
            :alt="alt"
            :loading="loading"
            class="h-auto w-full"
        />
        <!-- In-game chat look: left-aligned over the screenshot, sized to the image width, outlined for any background. -->
        <figcaption
            v-for="(text, place) in {
                top: panel.text,
                bottom: panel.text_bottom,
            }"
            v-show="text"
            :key="place"
            :class="[
                'absolute inset-x-0 px-[1.5cqw] leading-tight font-semibold break-words [text-shadow:0_0_2px_#000,1px_1px_1px_#000,-1px_-1px_1px_#000,1px_-1px_1px_#000,-1px_1px_1px_#000]',
                chatSize[panel.chat_size ?? 'md'],
                place === 'top' ? 'top-0 pt-[1.2cqw]' : 'bottom-0 pb-[1.2cqw]',
            ]"
        >
            <ChatLineText
                v-for="(line, j) in parseChatlog(text ?? '')"
                :key="j"
                :line="line"
            />
        </figcaption>
    </figure>
</template>
