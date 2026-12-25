<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Edit3, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/AnnouncementController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import PagerNav from '@/components/common/PagerNav.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useCrudModal } from '@/composables/useCrudModal';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type {
    AnnouncementRecord,
    PaginatedData,
    SeoMetaPayload,
} from '@/types/content';
import { renderWhatsAppText } from '@/utils/whatsappText';

defineOptions({ layout: AdminLayout });

defineProps<{
    announcements: PaginatedData<AnnouncementRecord>;
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const deleting = ref(false);
const emptyForm = () => ({ title: '', body: '' });

const {
    editorOpen,
    editingId,
    saving,
    form,
    deleteTarget,
    openCreate,
    openEdit,
    closeEditor,
    requestDelete,
    clearDelete,
} = useCrudModal<ReturnType<typeof emptyForm>, AnnouncementRecord>(emptyForm);

const postedAt = (value: string) =>
    new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

function save() {
    router.visit(editingId.value === null ? store() : update(editingId.value), {
        data: form.value,
        preserveScroll: true,
        onStart: () => (saving.value = true),
        onSuccess: closeEditor,
        onError: (errors) => toast.error(Object.values(errors)[0]),
        onFinish: () => (saving.value = false),
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.visit(destroy(deleteTarget.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onSuccess: clearDelete,
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0 space-y-6">
        <UiCard class="flex items-center justify-between gap-4 p-4">
            <p class="text-xs text-white/55">
                Tampil di halaman publik. Pengumuman baru juga dikirim ke
                komunitas WhatsApp bila sudah diatur.
            </p>
            <UiButton @click="openCreate()">
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Buat Pengumuman</span>
            </UiButton>
        </UiCard>

        <UiCard
            v-if="!announcements.data.length"
            class="p-10 text-center text-sm text-white/50"
        >
            Belum ada pengumuman.
        </UiCard>

        <ul v-else class="space-y-3">
            <li v-for="item in announcements.data" :key="item.id">
                <UiCard class="flex items-start justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium">{{ item.title }}</p>
                        <p class="text-[11px] text-white/45">
                            {{ item.author_name }} ·
                            {{ postedAt(item.created_at) }}
                        </p>
                        <div
                            class="mt-2 line-clamp-3 text-xs whitespace-pre-line text-white/70"
                            v-html="renderWhatsAppText(item.body)"
                        ></div>
                    </div>
                    <div class="flex shrink-0 gap-1.5">
                        <UiButton
                            variant="outline"
                            size="icon"
                            :aria-label="`Edit ${item.title}`"
                            @click="
                                openEdit(item.id, {
                                    title: item.title,
                                    body: item.body,
                                })
                            "
                        >
                            <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                        </UiButton>
                        <UiButton
                            variant="outline"
                            size="icon"
                            class="border-red-500/40 text-red-300"
                            :aria-label="`Hapus ${item.title}`"
                            @click="requestDelete(item)"
                        >
                            <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                        </UiButton>
                    </div>
                </UiCard>
            </li>
        </ul>

        <PagerNav
            label="Halaman pengumuman"
            :current="announcements.current_page"
            :last="announcements.last_page"
            :href="(page) => index.url({ query: page > 1 ? { page } : {} })"
        />

        <UiDialog
            v-model:open="editorOpen"
            :title="editingId !== null ? 'Edit Pengumuman' : 'Buat Pengumuman'"
            max-width-class="max-w-lg"
        >
            <form class="space-y-4" @submit.prevent="save">
                <div>
                    <UiLabel for="announcement-title">Judul *</UiLabel>
                    <UiInput
                        id="announcement-title"
                        v-model="form.title"
                        required
                        maxlength="160"
                    />
                </div>
                <div>
                    <UiLabel for="announcement-body">Isi *</UiLabel>
                    <UiTextarea
                        id="announcement-body"
                        v-model="form.body"
                        required
                        maxlength="4000"
                        rows="8"
                    />
                    <p class="mt-1 text-[10px] text-white/40">
                        Format WhatsApp: *tebal*, _miring_, ~coret~, `kode`,
                        &gt; kutipan, - daftar.
                    </p>
                    <p
                        v-if="editingId !== null"
                        class="mt-1 text-[10px] text-white/40"
                    >
                        Perubahan tidak dikirim ulang ke WhatsApp.
                    </p>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <UiButton variant="outline" @click="closeEditor">
                        Batal
                    </UiButton>
                    <UiButton type="submit" :disabled="saving">
                        {{ saving ? 'Menyimpan...' : 'Simpan' }}
                    </UiButton>
                </div>
            </form>
        </UiDialog>

        <DeleteConfirmDialog
            :open="deleteTarget !== null"
            :message="`Hapus pengumuman &quot;${deleteTarget?.title}&quot;? Pesan di WhatsApp tidak ikut terhapus.`"
            :loading="deleting"
            @update:open="clearDelete"
            @confirm="confirmDelete"
        />
    </div>
</template>
