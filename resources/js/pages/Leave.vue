<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ImagePlus, X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';
import { store } from '@/actions/App/Http/Controllers/LeaveController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDateInput from '@/components/ui/UiDateInput.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload } from '@/types/content';
import { prepareImageForUpload } from '@/utils/imageCompress';

defineOptions({ layout: AppLayout });

defineProps<{
    member: { id: number; ic_name: string };
    configured: boolean;
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const fileInput = ref<HTMLInputElement | null>(null);
const preview = ref('');

const form = useForm<{
    starts_on: string;
    ends_on: string;
    reason: string;
    proof: File | null;
}>({ starts_on: '', ends_on: '', reason: '', proof: null });

// Most notices cover one day or a run of days: keep the end from falling behind the start.
watch(
    () => form.starts_on,
    (start) => {
        if (start && (!form.ends_on || form.ends_on < start)) {
            form.ends_on = start;
        }
    },
);

function clearProof() {
    URL.revokeObjectURL(preview.value);
    preview.value = '';
    form.proof = null;
    if (fileInput.value) fileInput.value.value = '';
}

async function pickProof(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;

    try {
        form.proof = (await prepareImageForUpload(file)).file;
        URL.revokeObjectURL(preview.value);
        preview.value = URL.createObjectURL(form.proof);
    } catch (err) {
        toast.error(
            err instanceof Error ? err.message : 'Gagal memproses gambar.',
        );
    }
}

function submit() {
    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            clearProof();
        },
    });
}

onBeforeUnmount(() => URL.revokeObjectURL(preview.value));
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-6 sm:py-14">
        <header class="mb-8">
            <p class="text-[10px] tracking-[.35em] text-gold uppercase">
                Laporan ke High Command
            </p>
            <h1
                class="mt-2 font-heading text-4xl font-bold uppercase sm:text-5xl"
            >
                Form <span class="text-gold">Perizinan.</span>
            </h1>
            <p class="mt-3 text-sm text-white/60">
                Kirim sebelum aktivitas gangster yang penting jika kamu tidak
                bisa masuk kota. Pengajuan langsung masuk ke channel Discord
                High Command.
            </p>
        </header>

        <p
            v-if="!configured"
            role="alert"
            class="mb-6 border border-yellow-500/40 bg-yellow-500/10 p-4 text-sm text-yellow-200"
        >
            Webhook Discord untuk perizinan belum diatur, jadi izin belum bisa
            dikirim. Hubungi admin.
        </p>

        <UiCard class="p-5 sm:p-6">
            <form class="space-y-5" @submit.prevent="submit">
                <div>
                    <UiLabel for="leave-name">Nama</UiLabel>
                    <UiInput
                        id="leave-name"
                        :model-value="member.ic_name"
                        readonly
                    />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <UiLabel for="leave-start">Mulai</UiLabel>
                        <UiDateInput
                            id="leave-start"
                            v-model="form.starts_on"
                        />
                        <p
                            v-if="form.errors.starts_on"
                            role="alert"
                            class="mt-1 text-xs text-red-400"
                        >
                            {{ form.errors.starts_on }}
                        </p>
                    </div>
                    <div>
                        <UiLabel for="leave-end">Sampai</UiLabel>
                        <UiDateInput id="leave-end" v-model="form.ends_on" />
                        <p
                            v-if="form.errors.ends_on"
                            role="alert"
                            class="mt-1 text-xs text-red-400"
                        >
                            {{ form.errors.ends_on }}
                        </p>
                    </div>
                </div>

                <div>
                    <UiLabel for="leave-reason">Alasan</UiLabel>
                    <UiTextarea
                        id="leave-reason"
                        v-model="form.reason"
                        rows="4"
                        maxlength="1000"
                        required
                    />
                    <p
                        v-if="form.errors.reason"
                        role="alert"
                        class="mt-1 text-xs text-red-400"
                    >
                        {{ form.errors.reason }}
                    </p>
                </div>

                <div>
                    <UiLabel for="leave-proof"
                        >Dokumentasi bukti (opsional)</UiLabel
                    >
                    <input
                        id="leave-proof"
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        @change="pickProof"
                    />
                    <div v-if="preview" class="relative">
                        <img
                            :src="preview"
                            alt="Pratinjau bukti"
                            class="max-h-72 w-full border border-white/10 object-contain"
                        />
                        <button
                            type="button"
                            class="absolute top-2 right-2 cursor-pointer bg-dark/80 p-1.5 text-cream hover:text-gold"
                            aria-label="Hapus bukti"
                            @click="clearProof"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                    <button
                        v-else
                        type="button"
                        class="flex w-full cursor-pointer items-center justify-center gap-2 border border-dashed border-white/20 py-6 text-xs tracking-wider text-white/60 uppercase transition hover:border-gold hover:text-gold"
                        @click="fileInput?.click()"
                    >
                        <ImagePlus class="h-4 w-4" aria-hidden="true" />
                        Pilih gambar
                    </button>
                    <p
                        v-if="form.errors.proof"
                        role="alert"
                        class="mt-1 text-xs text-red-400"
                    >
                        {{ form.errors.proof }}
                    </p>
                </div>

                <div class="flex justify-end">
                    <UiButton
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="form.processing || !configured"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Kirim Izin' }}
                    </UiButton>
                </div>
            </form>
        </UiCard>
    </main>
</template>
