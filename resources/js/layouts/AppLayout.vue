<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import JoinModal from '@/components/common/JoinModal.vue';
import ToastContainer from '@/components/common/ToastContainer.vue';
import AppFooter from '@/components/layout/AppFooter.vue';
import AppNavbar from '@/components/layout/AppNavbar.vue';
import { useToast } from '@/composables/useToast';

const page = usePage();
const toast = useToast();

watch(
    () => page.props.flash?.toast,
    (flashToast) => {
        if (flashToast?.message) {
            toast.show(flashToast.message, flashToast.type ?? 'info');
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-dark text-cream">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:bg-gold focus:px-4 focus:py-2 focus:text-xs focus:font-bold focus:tracking-widest focus:text-dark focus:uppercase"
        >
            Skip to main content
        </a>

        <AppNavbar />

        <div id="main-content" class="flex flex-1 flex-col">
            <slot />
        </div>

        <AppFooter />
        <JoinModal />
        <ToastContainer />
    </div>
</template>
