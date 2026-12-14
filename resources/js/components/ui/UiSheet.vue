<script setup lang="ts">
import {
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        open: boolean;
        side?: 'left' | 'right';
        title?: string;
        description?: string;
        panelClass?: string;
    }>(),
    {
        side: 'right',
        title: 'Menu Navigasi',
        description: 'Panel navigasi',
        panelClass: '',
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

    if (rawTarget?.closest('[data-toast-root]')) {
        event.preventDefault();
    }
}
</script>

<template>
    <DialogRoot :open="open" @update:open="(v) => emit('update:open', v)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm" />
            <DialogContent
                :class="
                    cn(
                        'fixed inset-y-0 z-50 flex w-72 max-w-[82vw] flex-col bg-surface text-cream shadow-2xl focus:outline-none',
                        props.side === 'left'
                            ? 'left-0 border-r border-gold/25'
                            : 'right-0 border-l border-gold/25',
                        props.panelClass,
                    )
                "
                @pointer-down-outside="handleInteractOutside"
                @focus-outside="handleInteractOutside"
                @interact-outside="handleInteractOutside"
            >
                <DialogTitle class="sr-only">{{ title }}</DialogTitle>
                <DialogDescription class="sr-only">{{ description }}</DialogDescription>
                <slot />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
