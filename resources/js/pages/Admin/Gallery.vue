<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Edit3, Eye, EyeOff, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/GalleryController';
import ImageInput from '@/components/admin/ImageInput.vue';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiDateInput from '@/components/ui/UiDateInput.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSwitch from '@/components/ui/UiSwitch.vue';
import { useCrudModal } from '@/composables/useCrudModal';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { GalleryItem, SeoMetaPayload } from '@/types/content';
import { formatDate } from '@/utils/date';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AdminLayout });

// Authors may add and edit, but deleting stays with officers.
const canDelete = usePage().props.auth?.user?.role !== 'author';

const props = defineProps<{
    items: GalleryItem[];
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const deleting = ref(false);

const emptyForm = () => ({
    title: '',
    image_url: '',
    category: '',
    taken_at: '',
    is_visible: true,
});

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
} = useCrudModal<ReturnType<typeof emptyForm>, GalleryItem>(emptyForm);

const categories = computed(() => [
    ...new Set(props.items.map((i) => i.category).filter(Boolean)),
]);

function edit(item: GalleryItem) {
    openEdit(item.id, {
        title: item.title,
        image_url: item.image_url,
        category: item.category,
        taken_at: item.taken_at ?? '',
        is_visible: item.is_visible ?? true,
    });
}

// Saves the photo as it is with only the flag flipped.
function toggleVisible(item: GalleryItem) {
    router.visit(update(item.id), {
        data: {
            title: item.title,
            image_url: item.image_url,
            category: item.category,
            taken_at: item.taken_at ?? '',
            is_visible: !(item.is_visible ?? true),
        },
        preserveScroll: true,
        onError: (errors) => toast.error(Object.values(errors)[0]),
    });
}

function save() {
    if (!form.value.image_url) {
        toast.error('Pilih atau tempel gambar terlebih dahulu.');
        return;
    }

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
            <p class="text-xs text-white/55">{{ items.length }} foto</p>
            <UiButton @click="openCreate()">
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Tambah Foto</span>
            </UiButton>
        </UiCard>

        <UiCard
            v-if="!items.length"
            class="p-10 text-center text-sm text-white/50"
        >
            Belum ada foto.
        </UiCard>

        <ul v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="item in items" :key="item.id">
                <UiCard class="relative overflow-hidden">
                    <span
                        v-if="item.is_visible === false"
                        class="absolute top-2 left-2 z-10 bg-dark/85 px-2 py-1 text-[10px] tracking-wider text-white/70 uppercase"
                    >
                        Disembunyikan
                    </span>
                    <img
                        :src="thumbUrl(item.image_url)"
                        @error="useOriginal($event, item.image_url)"
                        :alt="item.title"
                        loading="lazy"
                        :class="[
                            'aspect-[4/3] w-full object-cover transition',
                            item.is_visible === false && 'opacity-35 grayscale',
                        ]"
                    />
                    <div class="flex items-center justify-between gap-3 p-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm">{{ item.title }}</p>
                            <p
                                class="truncate text-[10px] tracking-wider text-white/45 uppercase"
                            >
                                {{
                                    [
                                        item.category,
                                        formatDate(item.taken_at ?? ''),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-1.5">
                            <UiButton
                                variant="outline"
                                size="icon"
                                :title="
                                    item.is_visible === false
                                        ? 'Tampilkan di galeri'
                                        : 'Sembunyikan dari galeri'
                                "
                                :aria-label="`${item.is_visible === false ? 'Tampilkan' : 'Sembunyikan'} ${item.title}`"
                                :aria-pressed="item.is_visible !== false"
                                @click="toggleVisible(item)"
                            >
                                <EyeOff
                                    v-if="item.is_visible === false"
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                                <Eye
                                    v-else
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </UiButton>
                            <UiButton
                                variant="outline"
                                size="icon"
                                :aria-label="`Edit ${item.title}`"
                                @click="edit(item)"
                            >
                                <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                            </UiButton>
                            <UiButton
                                variant="outline"
                                size="icon"
                                class="border-red-500/40 text-red-300"
                                v-if="canDelete"
                                :aria-label="`Hapus ${item.title}`"
                                @click="requestDelete(item)"
                            >
                                <Trash2
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </UiButton>
                        </div>
                    </div>
                </UiCard>
            </li>
        </ul>

        <UiDialog
            v-model:open="editorOpen"
            :title="editingId !== null ? 'Edit Foto' : 'Tambah Foto'"
            max-width-class="max-w-xl"
        >
            <form class="space-y-4" @submit.prevent="save">
                <ImageInput
                    id="gallery-img"
                    v-model="form.image_url"
                    label="Foto *"
                />
                <div>
                    <UiLabel for="gallery-title">Judul *</UiLabel>
                    <UiInput
                        id="gallery-title"
                        v-model="form.title"
                        required
                        maxlength="160"
                    />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel for="gallery-category">Kategori</UiLabel>
                        <UiInput
                            id="gallery-category"
                            v-model="form.category"
                            list="gallery-categories"
                            maxlength="80"
                            placeholder="Operasi, Meeting, Event..."
                        />
                        <datalist id="gallery-categories">
                            <option
                                v-for="c in categories"
                                :key="c"
                                :value="c"
                            />
                        </datalist>
                    </div>
                    <div>
                        <UiLabel for="gallery-date">Tanggal</UiLabel>
                        <UiDateInput
                            id="gallery-date"
                            v-model="form.taken_at"
                        />
                    </div>
                </div>
                <div
                    class="flex items-center justify-between gap-4 border border-white/10 px-3.5 py-3"
                >
                    <div>
                        <UiLabel for="gallery-visible" class="mb-0">
                            Tampilkan di galeri
                        </UiLabel>
                        <p class="text-[11px] text-white/45">
                            Matikan untuk menyembunyikan dari halaman publik
                            tanpa menghapus foto.
                        </p>
                    </div>
                    <UiSwitch id="gallery-visible" v-model="form.is_visible" />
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
            :message="`Hapus &quot;${deleteTarget?.title}&quot; dari galeri?`"
            :loading="deleting"
            @update:open="clearDelete"
            @confirm="confirmDelete"
        />
    </div>
</template>
