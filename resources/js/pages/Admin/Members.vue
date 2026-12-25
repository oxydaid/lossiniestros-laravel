<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Edit3, KeyRound, Plus, Search, Shield, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { index as membersIndex } from '@/actions/App/Http/Controllers/Admin/MemberController';
import PagerNav from '@/components/common/PagerNav.vue';
import {
    account as memberAccount,
    destroy as destroyMember,
    store as storeMember,
    role as memberRole,
    update as updateMember,
} from '@/actions/App/Http/Controllers/Admin/MemberController';
import ImageInput from '@/components/admin/ImageInput.vue';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect, { type SelectOption } from '@/components/ui/UiSelect.vue';
import UiSwitch from '@/components/ui/UiSwitch.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useCrudModal } from '@/composables/useCrudModal';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type {
    DivisionItem,
    Member,
    MemberPayload,
    MemberStatus,
    RankItem,
    SeoMetaPayload,
} from '@/types/content';
import { renderSafeMarkdown } from '@/utils/markdown';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    members: {
        data: Member[];
        current_page: number;
        last_page: number;
        total: number;
    };
    search: string;
    divisions: DivisionItem[];
    ranks: RankItem[];
    accountRoles: Record<number, 'member' | 'officer' | 'author'>;
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const search = ref(props.search);
const showBioPreview = ref(false);
const deleting = ref(false);

const page = usePage();
const issued = ref(page.props.flash?.account ?? null);
watch(
    () => page.props.flash?.account,
    (account) => {
        if (account) issued.value = account;
    },
);

function changeRole(member: Member, event: Event) {
    const role = (event.target as HTMLSelectElement).value;
    router.put(memberRole.url(member.id), { role }, { preserveScroll: true });
}

const accountTarget = ref<Member | null>(null);
const accountPassword = ref('');
const accountSaving = ref(false);

function issueAccount(member: Member) {
    accountPassword.value = '';
    accountTarget.value = member;
}

function saveAccount() {
    if (!accountTarget.value) return;
    router.post(
        memberAccount.url(accountTarget.value.id),
        { password: accountPassword.value },
        {
            preserveScroll: true,
            onStart: () => (accountSaving.value = true),
            onSuccess: () => (accountTarget.value = null),
            onError: (errors) => toast.error(Object.values(errors)[0]),
            onFinish: () => {
                accountSaving.value = false;
                accountPassword.value = '';
            },
        },
    );
}

const emptyForm = (): MemberPayload => ({
    ic_name: '',
    avatar_url:
        'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=85&w=700&auto=format&fit=crop',
    division: props.divisions[0]?.name ?? 'Tactical Operations',
    rank: props.ranks[props.ranks.length - 1]?.name ?? 'Soldado',
    bio: '',
    is_high_command: false,
    display_order: 100,
    status: 'Active',
});

const modal = useCrudModal<MemberPayload, Member>(emptyForm);

const divisionOptions = computed<SelectOption[]>(() => {
    const opts: SelectOption[] = props.divisions.map((d) => ({
        value: d.name,
        label: d.name,
        description: d.description || undefined,
    }));
    if (
        modal.form.value.division &&
        !opts.some((o) => o.value === modal.form.value.division)
    ) {
        opts.unshift({
            value: modal.form.value.division,
            label: modal.form.value.division,
        });
    }
    return opts;
});

const rankOptions = computed<SelectOption[]>(() => {
    const opts: SelectOption[] = props.ranks.map((r) => ({
        value: r.name,
        label: r.name,
        description: `Tier ${r.hierarchy_level}${r.description ? ` — ${r.description}` : ''}`,
    }));
    if (
        modal.form.value.rank &&
        !opts.some((o) => o.value === modal.form.value.rank)
    ) {
        opts.unshift({
            value: modal.form.value.rank,
            label: modal.form.value.rank,
        });
    }
    return opts;
});

const statusOptions: SelectOption[] = [
    { value: 'Active', label: 'Active' },
    { value: 'Inactive', label: 'Inactive' },
    { value: 'Retired', label: 'Retired' },
];

// Search runs on the server so only one page of members is ever loaded.
let searchTimer: ReturnType<typeof setTimeout>;
watch(search, (q) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        if (q.trim() === props.search) return;
        router.get(membersIndex.url(), q.trim() ? { search: q.trim() } : {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 350);
});

function pageHref(page: number) {
    return membersIndex.url({
        query: { ...(props.search ? { search: props.search } : {}), page },
    });
}

const bioPreviewHtml = computed(() => renderSafeMarkdown(modal.form.value.bio));

function openCreate() {
    showBioPreview.value = false;
    modal.openCreate();
}

function openEdit(member: Member) {
    showBioPreview.value = false;
    modal.openEdit(member.id, {
        ic_name: member.ic_name,
        avatar_url: member.avatar_url,
        division: member.division,
        rank: member.rank,
        bio: member.bio ?? '',
        is_high_command: member.is_high_command,
        display_order: member.display_order,
        status: member.status,
    });
}

function handleSaveMember() {
    modal.saving.value = true;
    const payload = { ...modal.form.value };

    const callbacks = {
        preserveScroll: true,
        onSuccess: () => {
            modal.closeEditor();
        },
        onError: (errors: Record<string, string>) => {
            const firstErr = Object.values(errors)[0];
            toast.error(firstErr || 'Gagal menyimpan member.');
        },
        onFinish: () => {
            modal.saving.value = false;
        },
    };

    if (modal.editingId.value !== null) {
        router.put(updateMember.url(modal.editingId.value), payload, callbacks);
    } else {
        router.post(storeMember.url(), payload, callbacks);
    }
}

function confirmDelete() {
    if (!modal.deleteTarget.value) return;
    deleting.value = true;
    router.delete(destroyMember.url(modal.deleteTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            modal.clearDelete();
        },
        onError: () => {
            toast.error('Gagal menghapus member.');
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

        <div class="min-w-0 space-y-6">
            <!-- Top Bar -->
            <UiCard
                class="flex flex-col justify-between gap-4 p-4 sm:flex-row sm:items-center"
            >
                <div class="relative max-w-md flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-white/40"
                        aria-hidden="true"
                    />
                    <UiInput
                        v-model="search"
                        type="search"
                        placeholder="Cari anggota berdasarkan nama IC, jabatan, divisi..."
                        class="pl-10 text-xs"
                    />
                </div>

                <UiButton @click="openCreate">
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Tambah Anggota</span>
                </UiButton>
            </UiCard>

            <!-- Members Table -->
            <UiCard class="min-w-0 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr
                                class="border-b border-white/10 bg-dark/40 text-[10px] tracking-[.2em] text-gold uppercase"
                            >
                                <th class="px-4 py-3.5">Anggota</th>
                                <th class="px-4 py-3.5">Divisi</th>
                                <th class="px-4 py-3.5">Jabatan</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5">Akses</th>
                                <th class="px-4 py-3.5">Urutan</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-sm">
                            <tr
                                v-for="m in members.data"
                                :key="m.id"
                                class="hover:bg-white/[0.02]"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            :src="thumbUrl(m.avatar_url)"
                                            @error="
                                                useOriginal(
                                                    $event,
                                                    m.avatar_url,
                                                )
                                            "
                                            :alt="m.ic_name"
                                            class="h-12 w-10 shrink-0 rounded-sm border border-white/10 bg-dark object-cover"
                                        />
                                        <div>
                                            <p
                                                class="flex items-center gap-1.5 font-semibold text-cream"
                                            >
                                                <span>{{ m.ic_name }}</span>
                                                <UiBadge
                                                    v-if="m.is_high_command"
                                                    variant="gold"
                                                    title="High Command"
                                                >
                                                    <Shield
                                                        class="h-2.5 w-2.5"
                                                    />
                                                    HC
                                                </UiBadge>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-white/70">
                                    {{ m.division }}
                                </td>
                                <td
                                    class="px-4 py-3 font-heading text-lg text-gold uppercase"
                                >
                                    {{ m.rank }}
                                </td>
                                <td class="px-4 py-3">
                                    <UiBadge
                                        :variant="
                                            m.status === 'Active'
                                                ? 'success'
                                                : m.status === 'Inactive'
                                                  ? 'warning'
                                                  : 'muted'
                                        "
                                    >
                                        {{ m.status }}
                                    </UiBadge>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <select
                                        v-if="accountRoles[m.id]"
                                        :value="accountRoles[m.id]"
                                        :aria-label="`Hak akses ${m.ic_name}`"
                                        class="rounded-sm border border-white/15 bg-dark px-2 py-1 text-cream"
                                        @change="changeRole(m, $event)"
                                    >
                                        <option value="member">Member</option>
                                        <option value="author">Author</option>
                                        <option value="officer">Officer</option>
                                    </select>
                                    <span v-else class="text-white/30">
                                        Belum ada akun
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-white/50">
                                    {{ m.display_order }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="inline-flex items-center gap-1.5"
                                    >
                                        <UiButton
                                            variant="outline"
                                            size="icon"
                                            title="Buat / reset akun login"
                                            :aria-label="`Akun login ${m.ic_name}`"
                                            @click="issueAccount(m)"
                                        >
                                            <KeyRound class="h-3.5 w-3.5" />
                                        </UiButton>
                                        <UiButton
                                            variant="outline"
                                            size="icon"
                                            :aria-label="`Edit ${m.ic_name}`"
                                            @click="openEdit(m)"
                                        >
                                            <Edit3 class="h-3.5 w-3.5" />
                                        </UiButton>
                                        <UiButton
                                            variant="outline"
                                            size="icon"
                                            class="hover:border-red-500 hover:text-red-400"
                                            :aria-label="`Hapus ${m.ic_name}`"
                                            @click="modal.requestDelete(m)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </UiButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </UiCard>

            <div
                class="flex flex-col items-center gap-3 sm:flex-row sm:justify-end sm:gap-5"
            >
                <PagerNav
                    label="Halaman anggota"
                    :current="members.current_page"
                    :last="members.last_page"
                    :href="pageHref"
                    class="!mt-0"
                />
                <p class="text-[11px] text-white/45">
                    {{ members.total }} anggota{{
                        search ? ` untuk "${search}"` : ''
                    }}
                </p>
            </div>

            <UiDialog
                :open="accountTarget !== null"
                :title="`Akun login ${accountTarget?.ic_name ?? ''}`"
                description="Ketik password untuk anggota ini. Jika akun sudah ada, password lamanya tidak berlaku lagi."
                max-width-class="max-w-md"
                @update:open="(v) => !v && (accountTarget = null)"
            >
                <form class="space-y-4" @submit.prevent="saveAccount">
                    <div>
                        <UiLabel for="account-password"
                            >Password baru *</UiLabel
                        >
                        <UiInput
                            id="account-password"
                            v-model="accountPassword"
                            type="text"
                            autocomplete="new-password"
                            required
                            minlength="8"
                            maxlength="72"
                            placeholder="Minimal 8 karakter"
                        />
                    </div>
                    <div class="flex justify-end gap-2">
                        <UiButton
                            variant="outline"
                            @click="accountTarget = null"
                        >
                            Batal
                        </UiButton>
                        <UiButton type="submit" :disabled="accountSaving">
                            {{ accountSaving ? 'Menyimpan...' : 'Simpan' }}
                        </UiButton>
                    </div>
                </form>
            </UiDialog>

            <UiDialog
                :open="issued !== null"
                :title="`Akun ${issued?.member ?? ''}`"
                description="Catat dan kirim ke anggota."
                max-width-class="max-w-md"
                @update:open="issued = null"
            >
                <dl class="space-y-2 font-mono text-sm select-all">
                    <div>Username: {{ issued?.username }}</div>
                    <div>Password: {{ issued?.password }}</div>
                </dl>
            </UiDialog>

            <!-- Create / Edit Member Modal -->
            <UiDialog
                v-model:open="modal.editorOpen.value"
                :title="
                    modal.editingId.value !== null
                        ? 'Edit Anggota'
                        : 'Tambah Anggota Baru'
                "
                max-width-class="max-w-2xl"
            >
                <form class="space-y-5" @submit.prevent="handleSaveMember">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <UiLabel for="member-ic-name">Nama IC *</UiLabel>
                            <UiInput
                                id="member-ic-name"
                                v-model="modal.form.value.ic_name"
                                required
                                type="text"
                                placeholder="Contoh: Mateo Mendoza"
                            />
                        </div>

                        <div>
                            <UiLabel for="member-rank-select"
                                >Jabatan *</UiLabel
                            >
                            <UiSelect
                                id="member-rank-select"
                                v-model="modal.form.value.rank"
                                :options="rankOptions"
                                placeholder="Pilih Jabatan..."
                            />
                        </div>

                        <div>
                            <UiLabel for="member-division-select"
                                >Divisi *</UiLabel
                            >
                            <UiSelect
                                id="member-division-select"
                                v-model="modal.form.value.division"
                                :options="divisionOptions"
                                placeholder="Pilih Divisi..."
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <UiLabel for="member-status-select"
                                    >Status</UiLabel
                                >
                                <UiSelect
                                    id="member-status-select"
                                    :model-value="modal.form.value.status"
                                    :options="statusOptions"
                                    @update:model-value="
                                        (v) =>
                                            (modal.form.value.status =
                                                v as MemberStatus)
                                    "
                                />
                            </div>
                            <div>
                                <UiLabel for="member-order">Urutan</UiLabel>
                                <UiInput
                                    id="member-order"
                                    :model-value="
                                        modal.form.value.display_order
                                    "
                                    type="number"
                                    min="1"
                                    @update:model-value="
                                        (v) =>
                                            (modal.form.value.display_order =
                                                Number(v) || 100)
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between gap-4 rounded-md border border-white/10 bg-dark/50 px-4 py-3"
                    >
                        <div>
                            <p class="text-xs font-medium text-cream">
                                Tampilkan di High Command (Beranda)
                            </p>
                            <p class="text-[11px] text-white/45">
                                4 anggota High Command urutan teratas tampil di
                                halaman utama.
                            </p>
                        </div>
                        <UiSwitch v-model="modal.form.value.is_high_command" />
                    </div>

                    <ImageInput
                        id="member-avatar-input"
                        v-model="modal.form.value.avatar_url"
                        label="Foto Karakter IC"
                    />

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <UiLabel class="mb-0"
                                >Keterangan / Biografi IC (Markdown)</UiLabel
                            >
                            <button
                                type="button"
                                class="cursor-pointer text-[11px] tracking-wider text-gold uppercase hover:underline"
                                @click="showBioPreview = !showBioPreview"
                            >
                                {{
                                    showBioPreview
                                        ? 'Mode Edit'
                                        : 'Preview Typography'
                                }}
                            </button>
                        </div>

                        <UiTextarea
                            v-if="!showBioPreview"
                            v-model="modal.form.value.bio"
                            rows="5"
                            placeholder="Tulis biografi IC dengan Markdown (**bold**, *italic*, ### heading, > quote, - list)..."
                            class="font-mono text-xs"
                        />
                        <div
                            v-else
                            class="prose-cartel prose prose-sm max-h-60 max-w-none overflow-y-auto rounded-md border border-white/15 bg-dark p-4 prose-invert"
                            v-html="bioPreviewHtml"
                        />
                    </div>

                    <div
                        class="flex justify-end gap-3 border-t border-white/10 pt-4"
                    >
                        <UiButton variant="outline" @click="modal.closeEditor()"
                            >Batal</UiButton
                        >
                        <UiButton type="submit" :disabled="modal.saving.value">
                            {{
                                modal.saving.value
                                    ? 'Menyimpan...'
                                    : 'Simpan Anggota'
                            }}
                        </UiButton>
                    </div>
                </form>
            </UiDialog>

            <DeleteConfirmDialog
                :open="Boolean(modal.deleteTarget.value)"
                :loading="deleting"
                :message="`Yakin ingin menghapus anggota ${modal.deleteTarget.value?.ic_name ?? ''} secara permanen?`"
                @update:open="
                    (v) => {
                        if (!v) modal.clearDelete();
                    }
                "
                @confirm="confirmDelete"
            />
        </div>
    </div>
</template>
