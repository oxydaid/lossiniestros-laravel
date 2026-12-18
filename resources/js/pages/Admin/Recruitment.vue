<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Trash2, UserCheck } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    index,
    update,
} from '@/actions/App/Http/Controllers/Admin/RecruitmentController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type {
    PaginatedData,
    RecruitmentApplication,
    RecruitmentStatus,
    SeoMetaPayload,
} from '@/types/content';

defineOptions({ layout: AdminLayout });

defineProps<{
    applications: PaginatedData<RecruitmentApplication>;
    counts: Partial<Record<RecruitmentStatus, number>>;
    status: string;
    seo: SeoMetaPayload;
}>();

const statusMeta: Record<
    RecruitmentStatus,
    { label: string; variant: 'warning' | 'gold' | 'success' | 'muted' }
> = {
    pending: { label: 'Menunggu', variant: 'warning' },
    interview: { label: 'Interview', variant: 'gold' },
    accepted: { label: 'Diterima', variant: 'success' },
    rejected: { label: 'Ditolak', variant: 'muted' },
};
const statusOptions = Object.entries(statusMeta).map(([value, m]) => ({
    value,
    label: m.label,
}));

const selected = ref<RecruitmentApplication | null>(null);
const deleteTarget = ref<RecruitmentApplication | null>(null);
const deleting = ref(false);
const form = useForm({
    status: 'pending' as RecruitmentStatus,
    admin_notes: '',
});

function open(application: RecruitmentApplication) {
    selected.value = application;
    form.status = application.status;
    form.admin_notes = application.admin_notes;
}

function save() {
    if (!selected.value) return;
    form.submit(update(selected.value.id), {
        preserveScroll: true,
        onSuccess: () => (selected.value = null),
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.visit(destroy(deleteTarget.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onSuccess: () => (deleteTarget.value = null),
        onFinish: () => (deleting.value = false),
    });
}

const formatDateTime = (value: string) =>
    new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0 space-y-6">
        <UiCard class="flex flex-wrap gap-2 p-4">
            <Link
                v-for="option in [
                    { value: '', label: 'Semua' },
                    ...statusOptions,
                ]"
                :key="option.value"
                :href="
                    index.url(
                        option.value
                            ? { query: { status: option.value } }
                            : undefined,
                    )
                "
                preserve-scroll
                :class="[
                    'border px-3.5 py-2 text-[10px] tracking-[.2em] uppercase transition',
                    status === option.value
                        ? 'border-gold bg-gold font-bold text-dark'
                        : 'border-white/15 text-white/65 hover:border-gold',
                ]"
            >
                {{ option.label }}
                <span v-if="option.value" class="ml-1 opacity-70">
                    {{ counts[option.value as RecruitmentStatus] ?? 0 }}
                </span>
            </Link>
        </UiCard>

        <UiCard
            v-if="!applications.data.length"
            class="p-10 text-center text-sm text-white/50"
        >
            Belum ada lamaran.
        </UiCard>

        <ul v-else class="space-y-3">
            <li v-for="item in applications.data" :key="item.id">
                <UiCard class="flex flex-wrap items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 text-sm">
                            <span class="truncate">{{ item.ic_name }}</span>
                            <UiBadge :variant="statusMeta[item.status].variant">
                                {{ statusMeta[item.status].label }}
                            </UiBadge>
                        </p>
                        <p class="mt-1 truncate text-[11px] text-white/45">
                            {{ item.discord_tag }} ·
                            {{ formatDateTime(item.created_at) }}
                        </p>
                    </div>
                    <UiButton variant="outline" size="sm" @click="open(item)">
                        <UserCheck class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Tinjau</span>
                    </UiButton>
                    <UiButton
                        variant="outline"
                        size="icon"
                        class="border-red-500/40 text-red-300"
                        :aria-label="`Hapus lamaran ${item.ic_name}`"
                        @click="deleteTarget = item"
                    >
                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    </UiButton>
                </UiCard>
            </li>
        </ul>

        <div
            v-if="applications.last_page > 1"
            class="flex items-center justify-center gap-3 text-xs"
        >
            <Link
                v-if="applications.prev_page_url"
                :href="applications.prev_page_url"
                preserve-scroll
                class="border border-white/15 px-4 py-2 hover:border-gold"
            >
                Sebelumnya
            </Link>
            <span class="text-white/45">
                {{ applications.current_page }} / {{ applications.last_page }}
            </span>
            <Link
                v-if="applications.next_page_url"
                :href="applications.next_page_url"
                preserve-scroll
                class="border border-white/15 px-4 py-2 hover:border-gold"
            >
                Berikutnya
            </Link>
        </div>

        <UiDialog
            :open="selected !== null"
            :title="selected?.ic_name"
            :description="selected ? `Discord: ${selected.discord_tag}` : ''"
            max-width-class="max-w-2xl"
            @update:open="(v) => !v && (selected = null)"
        >
            <form v-if="selected" class="space-y-5" @submit.prevent="save">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt
                            class="text-[10px] tracking-wider text-gold uppercase"
                        >
                            WhatsApp (OOC)
                        </dt>
                        <dd>
                            <a
                                v-if="selected.whatsapp"
                                :href="`https://wa.me/${selected.whatsapp}`"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="underline hover:text-gold"
                            >
                                +{{ selected.whatsapp }}
                            </a>
                            <template v-else>-</template>
                        </dd>
                    </div>
                    <div>
                        <dt
                            class="text-[10px] tracking-wider text-gold uppercase"
                        >
                            Umur OOC
                        </dt>
                        <dd>{{ selected.ooc_age ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt
                            class="text-[10px] tracking-wider text-gold uppercase"
                        >
                            Jam Aktif
                        </dt>
                        <dd>{{ selected.active_hours || '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt
                            class="text-[10px] tracking-wider text-gold uppercase"
                        >
                            Pengalaman RP
                        </dt>
                        <dd class="whitespace-pre-line text-white/75">
                            {{ selected.rp_experience || '-' }}
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt
                            class="text-[10px] tracking-wider text-gold uppercase"
                        >
                            Alasan Bergabung
                        </dt>
                        <dd class="whitespace-pre-line text-white/75">
                            {{ selected.reason }}
                        </dd>
                    </div>
                </dl>

                <div class="grid gap-4 border-t border-white/10 pt-5">
                    <div>
                        <UiLabel for="app-status">Status</UiLabel>
                        <UiSelect
                            id="app-status"
                            v-model="form.status"
                            :options="statusOptions"
                        />
                    </div>
                    <div>
                        <UiLabel for="app-notes">Catatan Admin</UiLabel>
                        <UiTextarea
                            id="app-notes"
                            v-model="form.admin_notes"
                            rows="3"
                            maxlength="1000"
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <UiButton variant="outline" @click="selected = null">
                        Batal
                    </UiButton>
                    <UiButton type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </UiButton>
                </div>
            </form>
        </UiDialog>

        <DeleteConfirmDialog
            :open="deleteTarget !== null"
            :message="`Hapus lamaran &quot;${deleteTarget?.ic_name}&quot;?`"
            :loading="deleting"
            @update:open="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
