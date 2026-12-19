<script setup lang="ts">
import { CHAT_COLORS, type ChatLine } from '@/utils/chatlog';

defineProps<{ line: ChatLine }>();
</script>

<template>
    <p :class="CHAT_COLORS[line.kind]">
        <span v-if="line.command">{{ line.command + ' ' }}</span>
        <strong v-if="line.name" class="font-semibold">{{
            line.name + ': '
        }}</strong>
        <span>{{ line.body }}</span>
    </p>
</template>
