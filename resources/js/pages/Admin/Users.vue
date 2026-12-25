<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Edit3, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/UserController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { useCrudModal } from '@/composables/useCrudModal';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SeoMetaPayload } from '@/types/content';
import { formatDate, toDateInput } from '@/utils/date';

defineOptions({ layout: AdminLayout });

interface StaffUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'officer' | 'author';
    created_at: string;
}

defineProps<{ users: StaffUser[]; seo: SeoMetaPayload }>();

const toast = useToast();
const deleting = ref(false);
const selfId = computed(() => usePage().props.auth?.user?.id);

const emptyForm = () => ({
    name: '',
    email: '',
    role: 'officer',
    password: '',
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
} = useCrudModal<ReturnType<typeof emptyForm>, StaffUser>(emptyForm);

const roleOptions = [
    { value: 'author', label: 'Author — tulis SSRP & upload galeri' },
    { value: 'officer', label: 'Officer — galeri, SSRP, pelamar, pengumuman' },
    { value: 'admin', label: 'Admin — semua akses' },
];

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
                {{ users.length }} user staf (bukan member)
            </p>
            <UiButton @click="openCreate()">
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Tambah User</span>
            </UiButton>
        </UiCard>

        <UiCard
            v-if="!users.length"
            class="p-10 text-center text-sm text-white/50"
        >
            Belum ada user.
        </UiCard>

        <ul v-else class="space-y-3">
            <li v-for="user in users" :key="user.id">
                <UiCard class="flex items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="flex items-center gap-2 text-sm">
                            <span class="truncate">{{ user.name }}</span>
                            <UiBadge>{{ user.role }}</UiBadge>
                            <span
                                v-if="user.id === selfId"
                                class="text-[10px] text-gold"
                            >
                                (Anda)
                            </span>
                        </p>
                        <p class="truncate text-xs text-white/45">
                            {{ user.email }} · dibuat
                            {{
                                formatDate(
                                    toDateInput(new Date(user.created_at)),
                                )
                            }}
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-1.5">
                        <UiButton
                            variant="outline"
                            size="icon"
                            :aria-label="`Edit ${user.name}`"
                            @click="
                                openEdit(user.id, {
                                    name: user.name,
                                    email: user.email,
                                    role: user.role,
                                    password: '',
                                })
                            "
                        >
                            <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                        </UiButton>
                        <UiButton
                            variant="outline"
                            size="icon"
                            class="border-red-500/40 text-red-300"
                            :disabled="user.id === selfId"
                            :aria-label="`Hapus ${user.name}`"
                            @click="requestDelete(user)"
                        >
                            <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                        </UiButton>
                    </div>
                </UiCard>
            </li>
        </ul>

        <UiDialog
            v-model:open="editorOpen"
            :title="editingId !== null ? 'Edit User' : 'Tambah User'"
            max-width-class="max-w-md"
        >
            <form class="space-y-4" @submit.prevent="save">
                <div>
                    <UiLabel for="user-name">Username *</UiLabel>
                    <UiInput
                        id="user-name"
                        v-model="form.name"
                        required
                        maxlength="80"
                    />
                </div>
                <div>
                    <UiLabel for="user-email">Email *</UiLabel>
                    <UiInput
                        id="user-email"
                        v-model="form.email"
                        type="email"
                        required
                    />
                </div>
                <div>
                    <UiLabel for="user-role">Peran *</UiLabel>
                    <UiSelect
                        id="user-role"
                        v-model="form.role"
                        :options="roleOptions"
                    />
                </div>
                <div>
                    <UiLabel for="user-password">
                        Password
                        {{
                            editingId === null
                                ? '*'
                                : '(kosongkan jika tidak diubah)'
                        }}
                    </UiLabel>
                    <UiInput
                        id="user-password"
                        v-model="form.password"
                        type="password"
                        minlength="8"
                        autocomplete="new-password"
                        :required="editingId === null"
                    />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <UiButton variant="outline" @click="closeEditor"
                        >Batal</UiButton
                    >
                    <UiButton type="submit" :disabled="saving">
                        {{ saving ? 'Menyimpan...' : 'Simpan' }}
                    </UiButton>
                </div>
            </form>
        </UiDialog>

        <DeleteConfirmDialog
            :open="deleteTarget !== null"
            :message="`Hapus user &quot;${deleteTarget?.name}&quot;?`"
            :loading="deleting"
            @update:open="clearDelete"
            @confirm="confirmDelete"
        />
    </div>
</template>
