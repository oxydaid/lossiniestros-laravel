<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Award, Edit3, Layers, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy as destroyDivision,
    store as storeDivision,
    update as updateDivision,
} from '@/actions/App/Http/Controllers/Admin/DivisionController';
import {
    destroy as destroyRank,
    store as storeRank,
    update as updateRank,
} from '@/actions/App/Http/Controllers/Admin/RankController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useCrudModal } from '@/composables/useCrudModal';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { DivisionItem, RankItem, SeoMetaPayload } from '@/types/content';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    divisions: DivisionItem[];
    ranks: RankItem[];
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const deleting = ref(false);

const divModal = useCrudModal<{
    name: string;
    description: string;
    display_order: number;
}>(() => ({
    name: '',
    description: '',
    display_order: props.divisions.length + 1,
}));

const rankModal = useCrudModal<{
    name: string;
    hierarchy_level: number;
    description: string;
}>(() => ({
    name: '',
    hierarchy_level: props.ranks.length + 1,
    description: '',
}));

const deleteState = ref<{
    kind: 'division' | 'rank';
    id: number;
    name: string;
} | null>(null);

function openCreateDivision() {
    divModal.openCreate({
        name: '',
        description: '',
        display_order: props.divisions.length + 1,
    });
}

function openEditDivision(d: DivisionItem) {
    divModal.openEdit(d.id, {
        name: d.name,
        description: d.description,
        display_order: d.display_order,
    });
}

function saveDivision() {
    divModal.saving.value = true;
    const payload = { ...divModal.form.value };
    const callbacks = {
        preserveScroll: true,
        onSuccess: () => divModal.closeEditor(),
        onError: (errors: Record<string, string>) => {
            toast.error(Object.values(errors)[0] || 'Gagal menyimpan divisi.');
        },
        onFinish: () => {
            divModal.saving.value = false;
        },
    };

    if (divModal.editingId.value !== null) {
        router.put(
            updateDivision.url(divModal.editingId.value),
            payload,
            callbacks,
        );
    } else {
        router.post(storeDivision.url(), payload, callbacks);
    }
}

function openCreateRank() {
    rankModal.openCreate({
        name: '',
        hierarchy_level: props.ranks.length + 1,
        description: '',
    });
}

function openEditRank(r: RankItem) {
    rankModal.openEdit(r.id, {
        name: r.name,
        hierarchy_level: r.hierarchy_level,
        description: r.description,
    });
}

function saveRank() {
    rankModal.saving.value = true;
    const payload = { ...rankModal.form.value };
    const callbacks = {
        preserveScroll: true,
        onSuccess: () => rankModal.closeEditor(),
        onError: (errors: Record<string, string>) => {
            toast.error(Object.values(errors)[0] || 'Gagal menyimpan jabatan.');
        },
        onFinish: () => {
            rankModal.saving.value = false;
        },
    };

    if (rankModal.editingId.value !== null) {
        router.put(
            updateRank.url(rankModal.editingId.value),
            payload,
            callbacks,
        );
    } else {
        router.post(storeRank.url(), payload, callbacks);
    }
}

function confirmDelete() {
    if (!deleteState.value) return;
    const target = deleteState.value;
    deleting.value = true;
    const endpoint =
        target.kind === 'division'
            ? destroyDivision.url(target.id)
            : destroyRank.url(target.id);
    router.delete(endpoint, {
        preserveScroll: true,
        onSuccess: () => {
            deleteState.value = null;
        },
        onError: () => {
            toast.error('Gagal menghapus data.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <div>
        <SeoHead :seo="seo" />

        <div class="grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- DIVISIONS CARD -->
            <UiCard class="flex min-w-0 flex-col overflow-hidden p-4 sm:p-6">
                <div
                    class="mb-5 flex flex-col justify-between gap-3 border-b border-white/10 pb-4 sm:flex-row sm:items-start"
                >
                    <div class="min-w-0">
                        <h2
                            class="flex items-center gap-2 font-heading text-2xl text-gold uppercase"
                        >
                            <Layers
                                class="h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">Divisi</span>
                        </h2>
                        <p class="mt-1 text-xs break-words text-white/50">
                            Daftar divisi dipakai di form anggota &amp; filter
                            halaman anggota.
                        </p>
                    </div>

                    <UiButton
                        size="sm"
                        class="shrink-0 self-start sm:self-auto"
                        @click="openCreateDivision"
                    >
                        <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Tambah</span>
                    </UiButton>
                </div>

                <div class="min-w-0 space-y-3">
                    <div
                        v-for="div in divisions"
                        :key="div.id"
                        class="flex min-w-0 items-start justify-between gap-3 rounded-md border border-white/10 bg-dark/50 p-3.5 transition hover:border-gold/40 sm:p-4"
                    >
                        <div class="min-w-0 flex-1">
                            <div
                                class="flex min-w-0 flex-wrap items-center gap-2"
                            >
                                <UiBadge variant="muted" class="shrink-0"
                                    >#{{ div.display_order }}</UiBadge
                                >
                                <h3
                                    class="text-sm font-semibold break-words text-cream"
                                >
                                    {{ div.name }}
                                </h3>
                            </div>
                            <p
                                class="mt-1.5 text-xs leading-relaxed break-words text-white/50"
                            >
                                {{
                                    div.description ||
                                    'Belum ada deskripsi divisi.'
                                }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            <UiButton
                                variant="outline"
                                size="icon"
                                :aria-label="`Edit divisi ${div.name}`"
                                @click="openEditDivision(div)"
                            >
                                <Edit3 class="h-3.5 w-3.5" />
                            </UiButton>
                            <UiButton
                                variant="outline"
                                size="icon"
                                class="hover:border-red-500 hover:text-red-400"
                                :aria-label="`Hapus divisi ${div.name}`"
                                @click="
                                    deleteState = {
                                        kind: 'division',
                                        id: div.id,
                                        name: div.name,
                                    }
                                "
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </UiButton>
                        </div>
                    </div>
                </div>
            </UiCard>

            <!-- RANKS CARD -->
            <UiCard class="flex min-w-0 flex-col overflow-hidden p-4 sm:p-6">
                <div
                    class="mb-5 flex flex-col justify-between gap-3 border-b border-white/10 pb-4 sm:flex-row sm:items-start"
                >
                    <div class="min-w-0">
                        <h2
                            class="flex items-center gap-2 font-heading text-2xl text-gold uppercase"
                        >
                            <Award
                                class="h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">Jabatan / Rank</span>
                        </h2>
                        <p class="mt-1 text-xs break-words text-white/50">
                            Hierarki pangkat dalam faksi untuk dropdown
                            manajemen anggota.
                        </p>
                    </div>

                    <UiButton
                        size="sm"
                        class="shrink-0 self-start sm:self-auto"
                        @click="openCreateRank"
                    >
                        <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Tambah</span>
                    </UiButton>
                </div>

                <div class="min-w-0 space-y-3">
                    <div
                        v-for="rank in ranks"
                        :key="rank.id"
                        class="flex min-w-0 items-start justify-between gap-3 rounded-md border border-white/10 bg-dark/50 p-3.5 transition hover:border-gold/40 sm:p-4"
                    >
                        <div class="min-w-0 flex-1">
                            <div
                                class="flex min-w-0 flex-wrap items-center gap-2"
                            >
                                <UiBadge variant="gold" class="shrink-0"
                                    >Tier {{ rank.hierarchy_level }}</UiBadge
                                >
                                <h3
                                    class="font-heading text-xl break-words text-cream uppercase"
                                >
                                    {{ rank.name }}
                                </h3>
                            </div>
                            <p
                                class="mt-1.5 text-xs leading-relaxed break-words text-white/50"
                            >
                                {{
                                    rank.description ||
                                    'Belum ada deskripsi jabatan.'
                                }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            <UiButton
                                variant="outline"
                                size="icon"
                                :aria-label="`Edit jabatan ${rank.name}`"
                                @click="openEditRank(rank)"
                            >
                                <Edit3 class="h-3.5 w-3.5" />
                            </UiButton>
                            <UiButton
                                variant="outline"
                                size="icon"
                                class="hover:border-red-500 hover:text-red-400"
                                :aria-label="`Hapus jabatan ${rank.name}`"
                                @click="
                                    deleteState = {
                                        kind: 'rank',
                                        id: rank.id,
                                        name: rank.name,
                                    }
                                "
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </UiButton>
                        </div>
                    </div>
                </div>
            </UiCard>

            <!-- Division Modal -->
            <UiDialog
                v-model:open="divModal.editorOpen.value"
                :title="
                    divModal.editingId.value !== null
                        ? 'Edit Divisi'
                        : 'Tambah Divisi'
                "
                max-width-class="max-w-md"
            >
                <form class="space-y-4" @submit.prevent="saveDivision">
                    <div>
                        <UiLabel>Nama Divisi *</UiLabel>
                        <UiInput
                            v-model="divModal.form.value.name"
                            required
                            type="text"
                            placeholder="Contoh: Tactical Operations"
                        />
                    </div>
                    <div>
                        <UiLabel>Urutan Tampil</UiLabel>
                        <UiInput
                            :model-value="divModal.form.value.display_order"
                            type="number"
                            min="1"
                            @update:model-value="
                                (v) =>
                                    (divModal.form.value.display_order =
                                        Number(v) || 1)
                            "
                        />
                    </div>
                    <div>
                        <UiLabel>Deskripsi</UiLabel>
                        <UiTextarea
                            v-model="divModal.form.value.description"
                            rows="3"
                            placeholder="Tugas utama divisi..."
                        />
                    </div>
                    <div
                        class="flex justify-end gap-2.5 border-t border-white/10 pt-3"
                    >
                        <UiButton
                            variant="outline"
                            @click="divModal.closeEditor()"
                            >Batal</UiButton
                        >
                        <UiButton
                            type="submit"
                            :disabled="divModal.saving.value"
                        >
                            {{
                                divModal.saving.value
                                    ? 'Menyimpan...'
                                    : 'Simpan Divisi'
                            }}
                        </UiButton>
                    </div>
                </form>
            </UiDialog>

            <!-- Rank Modal -->
            <UiDialog
                v-model:open="rankModal.editorOpen.value"
                :title="
                    rankModal.editingId.value !== null
                        ? 'Edit Jabatan'
                        : 'Tambah Jabatan'
                "
                max-width-class="max-w-md"
            >
                <form class="space-y-4" @submit.prevent="saveRank">
                    <div>
                        <UiLabel>Nama Jabatan *</UiLabel>
                        <UiInput
                            v-model="rankModal.form.value.name"
                            required
                            type="text"
                            placeholder="Contoh: Sicario"
                        />
                    </div>
                    <div>
                        <UiLabel>Level Hierarki (1 = Tertinggi)</UiLabel>
                        <UiInput
                            :model-value="rankModal.form.value.hierarchy_level"
                            type="number"
                            min="1"
                            @update:model-value="
                                (v) =>
                                    (rankModal.form.value.hierarchy_level =
                                        Number(v) || 1)
                            "
                        />
                    </div>
                    <div>
                        <UiLabel>Deskripsi</UiLabel>
                        <UiTextarea
                            v-model="rankModal.form.value.description"
                            rows="3"
                            placeholder="Wewenang & peran jabatan..."
                        />
                    </div>
                    <div
                        class="flex justify-end gap-2.5 border-t border-white/10 pt-3"
                    >
                        <UiButton
                            variant="outline"
                            @click="rankModal.closeEditor()"
                            >Batal</UiButton
                        >
                        <UiButton
                            type="submit"
                            :disabled="rankModal.saving.value"
                        >
                            {{
                                rankModal.saving.value
                                    ? 'Menyimpan...'
                                    : 'Simpan Jabatan'
                            }}
                        </UiButton>
                    </div>
                </form>
            </UiDialog>

            <DeleteConfirmDialog
                :open="Boolean(deleteState)"
                :loading="deleting"
                :message="`Yakin ingin menghapus ${deleteState?.kind === 'division' ? 'divisi' : 'jabatan'} ${deleteState?.name ?? ''}?`"
                @update:open="
                    (v) => {
                        if (!v) deleteState = null;
                    }
                "
                @confirm="confirmDelete"
            />
        </div>
    </div>
</template>
