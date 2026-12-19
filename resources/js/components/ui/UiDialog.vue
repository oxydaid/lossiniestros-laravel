<script setup lang="ts">
import { X } from 'lucide-vue-next';
import {
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import UiButton from '@/components/ui/UiButton.vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title?: string;
        description?: string;
        maxWidthClass?: string;
        titleClass?: string;
        panelClass?: string;
        contentClass?: string;
        hideHeader?: boolean;
    }>(),
    {
        title: '',
        description: '',
        maxWidthClass: 'max-w-2xl',
        titleClass: 'text-gold',
        panelClass: '',
        contentClass: 'p-5 sm:p-7',
        hideHeader: false,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

function handleInteractOutside(event: Event) {
    const customEvent = event as CustomEvent<{ originalEvent?: Event }>;
    const rawTarget =
        (customEvent.detail?.originalEvent?.target as HTMLElement | null) ??
        (event.target as HTMLElement | null);

    if (
        rawTarget?.closest('[data-toast-root]') ||
        rawTarget?.closest('[data-reka-popper-content-wrapper]') ||
        rawTarget?.closest('[role="listbox"]')
    ) {
        event.preventDefault();
    }
}
</script>

<template>
    <DialogRoot :open="open" @update:open="(v) => emit('update:open', v)">
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm transition-opacity"
            />
            <div v-if="open" class="fixed inset-0 z-50 overflow-y-auto overscroll-contain p-3 sm:p-6">
                <div class="flex min-h-full items-center justify-center">
                    <DialogContent
                        :class="
                            cn(
                                'relative w-full rounded-lg border border-gold/30 bg-surface text-cream shadow-2xl focus:outline-none',
                                props.contentClass,
                                props.maxWidthClass,
                                props.panelClass,
                            )
                        "
                        @pointer-down-outside="handleInteractOutside"
                        @focus-outside="handleInteractOutside"
                        @interact-outside="handleInteractOutside"
                    >
                        <div
                            v-if="!hideHeader && (title || $slots.header)"
                            class="mb-5 flex items-start justify-between gap-4 border-b border-white/10 pb-4"
                        >
                            <div class="min-w-0">
                                <DialogTitle
                                    v-if="title"
                                    as="h3"
                                    :class="
                                        cn(
                                            'font-heading text-2xl leading-tight uppercase sm:text-3xl',
                                            props.titleClass,
                                        )
                                    "
                                >
                                    {{ title }}
                                </DialogTitle>
                                <DialogDescription
                                    v-if="description"
                                    class="mt-1 text-xs text-white/55"
                                >
                                    {{ description }}
                                </DialogDescription>
                                <slot name="header" />
                            </div>

                            <UiButton
                                variant="ghost"
                                size="icon"
                                class="shrink-0"
                                aria-label="Tutup dialog"
                                @click="emit('update:open', false)"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </UiButton>
                        </div>

                        <slot />
                    </DialogContent>
                </div>
            </div>
        </DialogPortal>
    </DialogRoot>
</template>
