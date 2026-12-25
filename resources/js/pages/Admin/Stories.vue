<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Edit3, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/StoryController';
import ChatlogEditor from '@/components/common/ChatlogEditor.vue';
import ImageInput from '@/components/admin/ImageInput.vue';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SsrpPanel from '@/components/common/SsrpPanel.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiDateInput from '@/components/ui/UiDateInput.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useCrudModal } from '@/composables/useCrudModal';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SeoMetaPayload, Story, StoryPanel } from '@/types/content';
import { formatDate } from '@/utils/date';
import { renderSafeMarkdown } from '@/utils/markdown';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AdminLayout });

// Authors may add and edit, but deleting stays with officers.
const canDelete = usePage().props.auth?.user?.role !== 'author';

defineProps<{
    stories: Story[];
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const deleting = ref(false);
const showPreview = ref(false);

// Gives every panel this panel's chat size, so one story reads evenly.
function applyScaleToAll(scale: number) {
    form.value.panels.forEach((panel) => (panel.chat_scale = scale));
    toast.success(`Ukuran chat ${scale}% diterapkan ke semua panel.`);
}

// `key` keeps each panel's inputs with it when panels are moved or removed.
let panelKey = 0;
const newPanel = (panel: StoryPanel = { image_url: '', text: '' }) => ({
    ...panel,
    text_bottom: panel.text_bottom ?? '',
    chat_scale: panel.chat_scale ?? 100,
    key: ++panelKey,
});
const emptyForm = () => ({
    title: '',
    story_date: '',
    participants: '',
    narrative: '',
    panels: [newPanel()],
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
} = useCrudModal<ReturnType<typeof emptyForm>, Story>(emptyForm);

const participantNames = computed(() =>
    form.value.participants
        .split(/[,;\n]/)
        .map((name) => name.trim())
        .filter(Boolean),
);

const previewHtml = computed(() => renderSafeMarkdown(form.value.narrative));

function create() {
    showPreview.value = false;
    openCreate();
}

function edit(story: Story) {
    showPreview.value = false;
    openEdit(story.id, {
        title: story.title,
        story_date: story.story_date ?? '',
        participants: story.participants,
        narrative: story.narrative,
        panels: story.panels.map(newPanel),
    });
}

function movePanel(index: number, step: -1 | 1) {
    const panels = form.value.panels;
    [panels[index], panels[index + step]] = [
        panels[index + step],
        panels[index],
    ];
}

function save() {
    if (form.value.panels.some((p) => !p.image_url)) {
        toast.error('Setiap panel wajib punya gambar.');
        return;
    }

    router.visit(editingId.value === null ? store() : update(editingId.value), {
        data: {
            ...form.value,
            panels: form.value.panels.map(
                ({ image_url, text, text_bottom, chat_scale }) => ({
                    image_url,
                    text,
                    text_bottom,
                    chat_scale,
                }),
            ),
        },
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
            <p class="text-xs text-white/55">{{ stories.length }} cerita</p>
            <UiButton @click="create">
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Tulis Cerita</span>
            </UiButton>
        </UiCard>

        <UiCard
            v-if="!stories.length"
            class="p-10 text-center text-sm text-white/50"
        >
            Belum ada cerita.
        </UiCard>

        <ul v-else class="space-y-3">
            <li v-for="story in stories" :key="story.id">
                <UiCard class="flex items-center gap-3 p-3">
                    <img
                        :src="thumbUrl(story.panels[0]?.image_url ?? '')"
                        @error="
                            useOriginal(
                                $event,
                                story.panels[0]?.image_url ?? '',
                            )
                        "
                        alt=""
                        loading="lazy"
                        class="aspect-video w-24 shrink-0 object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm">{{ story.title }}</p>
                        <p
                            class="truncate text-[10px] tracking-wider text-white/45 uppercase"
                        >
                            {{
                                [
                                    formatDate(story.story_date ?? ''),
                                    `${story.panels.length} panel`,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                    <UiButton
                        variant="outline"
                        size="icon"
                        :aria-label="`Edit ${story.title}`"
                        @click="edit(story)"
                    >
                        <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                    </UiButton>
                    <UiButton
                        variant="outline"
                        size="icon"
                        class="border-red-500/40 text-red-300"
                        v-if="canDelete"
                        :aria-label="`Hapus ${story.title}`"
                        @click="requestDelete(story)"
                    >
                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    </UiButton>
                </UiCard>
            </li>
        </ul>

        <UiDialog
            v-model:open="editorOpen"
            :title="editingId !== null ? 'Edit Cerita' : 'Tulis Cerita'"
            max-width-class="max-w-3xl"
        >
            <form class="space-y-4" @submit.prevent="save">
                <div>
                    <UiLabel for="story-title">Judul *</UiLabel>
                    <UiInput
                        id="story-title"
                        v-model="form.title"
                        required
                        maxlength="160"
                    />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel for="story-date">Tanggal</UiLabel>
                        <UiDateInput
                            id="story-date"
                            v-model="form.story_date"
                        />
                    </div>
                    <div>
                        <UiLabel for="story-participants">
                            Anggota Terlibat
                        </UiLabel>
                        <UiInput
                            id="story-participants"
                            v-model="form.participants"
                            maxlength="500"
                            placeholder="Nama IC, Nama IC"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <UiLabel for="story-narrative">
                            Narasi Pembuka (Markdown, opsional)
                        </UiLabel>
                        <button
                            type="button"
                            class="cursor-pointer text-[11px] tracking-wider text-gold uppercase hover:underline"
                            @click="showPreview = !showPreview"
                        >
                            {{ showPreview ? 'Edit' : 'Preview' }}
                        </button>
                    </div>
                    <UiTextarea
                        v-if="!showPreview"
                        id="story-narrative"
                        v-model="form.narrative"
                        rows="5"
                        maxlength="5000"
                        class="font-mono text-xs"
                    />
                    <div
                        v-else
                        class="prose-cartel prose prose-sm max-h-60 max-w-none overflow-y-auto rounded-md border border-white/15 bg-dark p-4 prose-invert"
                        v-html="previewHtml"
                    />
                </div>

                <fieldset
                    v-for="(panel, index) in form.panels"
                    :key="panel.key"
                    class="min-w-0 space-y-3 border border-white/10 p-3.5"
                >
                    <legend
                        class="px-1.5 text-[10px] tracking-[.2em] text-gold uppercase"
                    >
                        Panel {{ index + 1 }}
                    </legend>
                    <ImageInput
                        :id="`panel-img-${panel.key}`"
                        v-model="panel.image_url"
                        label="Screenshot *"
                    />
                    <ChatlogEditor
                        :id="`panel-text-${panel.key}`"
                        v-model:top="panel.text"
                        v-model:bottom="panel.text_bottom"
                        :names="participantNames"
                    />
                    <div v-if="panel.image_url">
                        <p
                            class="mb-1.5 text-[10px] tracking-wider text-white/50 uppercase"
                        >
                            Pratinjau
                        </p>
                        <SsrpPanel
                            :panel="panel"
                            :alt="`Pratinjau panel ${index + 1}`"
                            :download-name="`ssrp-panel-${index + 1}`"
                        />
                    </div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex flex-wrap items-center gap-2.5">
                            <label
                                :for="`panel-scale-${panel.key}`"
                                class="text-[10px] tracking-wider whitespace-nowrap text-white/50 uppercase"
                            >
                                Ukuran chat
                                <span class="text-gold tabular-nums"
                                    >{{ panel.chat_scale }}%</span
                                >
                            </label>
                            <input
                                :id="`panel-scale-${panel.key}`"
                                v-model.number="panel.chat_scale"
                                type="range"
                                min="50"
                                max="130"
                                step="10"
                                list="chat-scale-steps"
                                class="w-36 cursor-pointer accent-gold"
                            />
                            <button
                                v-if="form.panels.length > 1"
                                type="button"
                                class="cursor-pointer border border-white/15 px-2.5 py-1 text-[10px] tracking-wider text-white/65 uppercase transition hover:border-gold hover:text-gold"
                                @click="applyScaleToAll(panel.chat_scale)"
                            >
                                Terapkan ke semua panel
                            </button>
                        </div>
                        <div class="flex justify-end gap-1.5">
                            <UiButton
                                variant="outline"
                                size="icon"
                                aria-label="Naikkan panel"
                                :disabled="index === 0"
                                @click="movePanel(index, -1)"
                            >
                                <ArrowUp
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </UiButton>
                            <UiButton
                                variant="outline"
                                size="icon"
                                aria-label="Turunkan panel"
                                :disabled="index === form.panels.length - 1"
                                @click="movePanel(index, 1)"
                            >
                                <ArrowDown
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </UiButton>
                            <UiButton
                                variant="outline"
                                size="icon"
                                class="border-red-500/40 text-red-300"
                                aria-label="Hapus panel"
                                :disabled="form.panels.length === 1"
                                @click="form.panels.splice(index, 1)"
                            >
                                <Trash2
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </UiButton>
                        </div>
                    </div>
                </fieldset>

                <datalist id="chat-scale-steps">
                    <option v-for="n in 9" :key="n" :value="40 + n * 10" />
                </datalist>

                <UiButton
                    variant="outline"
                    class="w-full"
                    :disabled="form.panels.length >= 60"
                    @click="form.panels.push(newPanel())"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Tambah Panel</span>
                </UiButton>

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
            :message="`Hapus cerita &quot;${deleteTarget?.title}&quot; beserta semua panelnya?`"
            :loading="deleting"
            @update:open="clearDelete"
            @confirm="confirmDelete"
        />
    </div>
</template>
