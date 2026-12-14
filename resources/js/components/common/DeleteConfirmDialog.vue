<script setup lang="ts">
import UiButton from '@/components/ui/UiButton.vue';
import UiDialog from '@/components/ui/UiDialog.vue';

defineProps<{
    open: boolean;
    message: string;
    loading?: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();
</script>

<template>
    <UiDialog
        :open="open"
        title="Konfirmasi Hapus"
        title-class="text-red-400"
        max-width-class="max-w-md"
        panel-class="border-red-500/40"
        @update:open="(v) => emit('update:open', v)"
    >
        <p class="text-sm text-white/75">
            {{ message }}
        </p>
        <div class="mt-6 flex justify-end gap-3">
            <UiButton
                variant="outline"
                :disabled="loading"
                @click="emit('update:open', false)"
            >
                Batal
            </UiButton>
            <UiButton
                variant="destructive"
                :disabled="loading"
                @click="emit('confirm')"
            >
                {{ loading ? 'Menghapus...' : 'Hapus' }}
            </UiButton>
        </div>
    </UiDialog>
</template>
