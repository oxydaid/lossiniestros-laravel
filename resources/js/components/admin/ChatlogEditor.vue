<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import ChatLineText from '@/components/common/ChatLineText.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import {
    applyFormat,
    applyName,
    CHAT_FORMATS,
    parseChatlog,
    type ChatKind,
} from '@/utils/chatlog';

const props = withDefaults(
    defineProps<{ id: string; names?: string[]; label?: string }>(),
    { names: undefined, label: 'Dialog / chatlog' },
);
const model = defineModel<string>({ required: true });

const preview = computed(() => parseChatlog(model.value));
const speaker = ref('');

// Alt+1 … Alt+9, Alt+0 pick the formats in the order of the buttons.
const shortcut = (index: number) => (index + 1) % 10;

/** Rewrites every line the cursor or selection touches. */
function editLines(transform: (line: string) => string) {
    const field = document.getElementById(props.id) as HTMLTextAreaElement;
    const text = model.value;
    const { selectionStart, selectionEnd } = field;
    const end =
        selectionEnd > selectionStart && text[selectionEnd - 1] === '\n'
            ? selectionEnd - 1
            : selectionEnd;
    const from = text.lastIndexOf('\n', selectionStart - 1) + 1;
    const to =
        text.indexOf('\n', end) === -1 ? text.length : text.indexOf('\n', end);

    const block = text.slice(from, to).split('\n').map(transform).join('\n');
    model.value = text.slice(0, from) + block + text.slice(to);

    // On an empty line put the caret where typing continues, inside (( )) for OOC.
    const blank = text.slice(from, to).trim() === '';
    const caret =
        from + block.length - (blank && block.endsWith(' ))') ? 3 : 0);

    void nextTick(() => {
        field.focus();
        if (blank) field.setSelectionRange(caret, caret);
        else field.setSelectionRange(from, from + block.length);
    });
}

const format = (kind: ChatKind) => editLines((line) => applyFormat(line, kind));

function addName(name: string) {
    const clean = name.trim();
    if (clean) editLines((line) => applyName(line, clean));
}

function onKeydown(event: KeyboardEvent) {
    if (!event.altKey || event.ctrlKey || event.metaKey) return;
    const index = CHAT_FORMATS.findIndex(
        (_, i) => event.code === `Digit${shortcut(i)}`,
    );
    if (index === -1) return;
    event.preventDefault();
    format(CHAT_FORMATS[index].kind);
}
</script>

<template>
    <div>
        <UiLabel :for="id">{{ label }}</UiLabel>
        <div
            class="mb-2 flex flex-wrap gap-1.5"
            role="toolbar"
            aria-label="Format chatlog"
        >
            <button
                v-for="(item, i) in CHAT_FORMATS"
                :key="item.kind"
                type="button"
                :title="`${item.command || item.label} (Alt+${shortcut(i)})`"
                :class="[
                    'cursor-pointer border border-white/15 bg-dark/90 px-2.5 py-1 text-[11px] font-semibold transition hover:border-gold',
                    item.color,
                ]"
                @click="format(item.kind)"
            >
                {{ item.label }}
            </button>
        </div>
        <div class="mb-2 flex flex-wrap items-center gap-1.5">
            <input
                v-model="speaker"
                type="text"
                maxlength="40"
                aria-label="Nama pembicara"
                placeholder="Nama: Alex Shandy"
                class="h-7 w-44 border border-white/15 bg-dark/90 px-2.5 text-[11px] text-cream outline-none focus:border-gold"
                @keydown.enter.prevent="addName(speaker)"
            />
            <button
                type="button"
                class="cursor-pointer border border-gold/60 px-2.5 py-1 text-[11px] font-semibold text-gold transition hover:bg-gold hover:text-dark"
                :disabled="!speaker.trim()"
                @click="addName(speaker)"
            >
                + Nama
            </button>
            <button
                v-for="name in names"
                :key="name"
                type="button"
                class="cursor-pointer border border-white/15 bg-dark/90 px-2.5 py-1 text-[11px] text-white/75 transition hover:border-gold hover:text-gold"
                @click="addName(name)"
            >
                {{ name }}
            </button>
        </div>
        <UiTextarea
            :id="id"
            v-model="model"
            rows="4"
            maxlength="5000"
            placeholder="/me membuka pintu gudang&#10;Carlos: Semua aman?&#10;/r Unit 3 siap"
            @keydown="onKeydown"
        />
        <p class="mt-1 text-[10px] text-white/40">
            Pilih baris lalu klik format, atau tekan Alt+angka. Teks tanpa
            perintah = chat biasa; (( teks )) = OOC. "Nama: teks" menebalkan
            nama.
        </p>
        <div
            v-if="preview.length"
            class="mt-2 space-y-0.5 border border-white/10 bg-black/40 px-3 py-2 text-xs break-words"
            aria-label="Pratinjau warna"
        >
            <ChatLineText v-for="(line, i) in preview" :key="i" :line="line" />
        </div>
    </div>
</template>
