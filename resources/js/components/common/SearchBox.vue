<script setup lang="ts">
import { Search, X } from 'lucide-vue-next';

defineProps<{ label: string; placeholder: string }>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="relative max-w-md flex-1">
        <Search
            class="absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-white/40"
            aria-hidden="true"
        />
        <input
            v-model="model"
            type="search"
            :aria-label="label"
            :placeholder="placeholder"
            class="w-full border border-white/15 bg-surface py-2.5 pr-9 pl-10 text-sm text-cream transition outline-none focus:border-gold [&::-webkit-search-cancel-button]:hidden"
        />
        <button
            v-if="model"
            type="button"
            class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-white/45 hover:text-gold"
            aria-label="Hapus pencarian"
            @click="model = ''"
        >
            <X class="h-4 w-4" />
        </button>
    </div>
</template>
