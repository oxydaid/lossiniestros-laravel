<script setup lang="ts">
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { useToast } from '@/composables/useToast';

const toast = useToast();
</script>

<template>
    <div
        data-toast-root
        aria-live="polite"
        aria-atomic="true"
        class="pointer-events-none fixed right-5 bottom-5 z-[100] flex w-[calc(100vw-2.5rem)] max-w-sm flex-col gap-2.5"
    >
        <TransitionGroup
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-2"
        >
            <div
                v-for="item in toast.items.value"
                :key="item.id"
                role="status"
                :class="[
                    'pointer-events-auto flex items-start gap-3 border px-4 py-3.5 text-xs shadow-xl backdrop-blur-md',
                    item.type === 'success'
                        ? 'border-gold/60 bg-surface/95 text-cream'
                        : item.type === 'error'
                          ? 'border-red-500/60 bg-red-950/95 text-red-100'
                          : 'border-white/20 bg-surface/95 text-cream',
                ]"
                @pointerdown.stop
            >
                <CheckCircle2
                    v-if="item.type === 'success'"
                    class="mt-0.5 h-4 w-4 shrink-0 text-gold"
                />
                <AlertCircle
                    v-else-if="item.type === 'error'"
                    class="mt-0.5 h-4 w-4 shrink-0 text-red-400"
                />
                <Info v-else class="mt-0.5 h-4 w-4 shrink-0 text-gold" />

                <p class="flex-1 leading-relaxed">{{ item.message }}</p>

                <button
                    type="button"
                    class="cursor-pointer text-white/50 hover:text-white"
                    aria-label="Tutup notifikasi"
                    @pointerdown.stop
                    @click.stop="toast.dismiss(item.id)"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
