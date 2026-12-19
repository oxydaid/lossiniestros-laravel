<script setup lang="ts">
import { CalendarCheck, X } from 'lucide-vue-next';
import { computed } from 'vue';
import UiInput from '@/components/ui/UiInput.vue';
import { formatDate, toDateInput } from '@/utils/date';

defineProps<{ id: string }>();
const model = defineModel<string>({ required: true });

const readable = computed(() => formatDate(model.value));
</script>

<template>
    <div>
        <!-- The native picker follows the browser's date format; the line below always reads in Indonesian. -->
        <UiInput
            :id="id"
            v-model="model"
            type="date"
            class="date-input block"
        />
        <div class="mt-1.5 flex items-center justify-between gap-2">
            <p class="text-xs text-gold" aria-live="polite">
                {{ readable || 'Belum ada tanggal' }}
            </p>
            <div class="flex gap-3 text-[11px] text-white/55">
                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1 hover:text-gold"
                    @click="model = toDateInput(new Date())"
                >
                    <CalendarCheck class="h-3 w-3" aria-hidden="true" />
                    Hari ini
                </button>
                <button
                    v-if="model"
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1 hover:text-red-300"
                    @click="model = ''"
                >
                    <X class="h-3 w-3" aria-hidden="true" />
                    Hapus
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.date-input {
    color-scheme: dark;
}

.date-input::-webkit-calendar-picker-indicator {
    cursor: pointer;
    opacity: 0.7;
}

.date-input::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
}
</style>
