<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Check,
    ExternalLink,
    MessageCircle,
    Send,
    ShieldCheck,
    UserPlus,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { store as submitApplication } from '@/actions/App/Http/Controllers/RecruitmentController';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useJoinModal } from '@/composables/useJoinModal';

const page = usePage();
const { joinModalOpen, closeJoinModal } = useJoinModal();
const modal = computed(() => page.props.site.joinModal);

const activeTab = ref<'info' | 'form'>('info');
const submitted = ref(false);
const form = useForm({
    ic_name: '',
    ooc_age: '',
    discord_tag: '',
    whatsapp: '',
    active_hours: '',
    rp_experience: '',
    reason: '',
    hp_check: '',
});

function submit() {
    form.submit(submitApplication(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            submitted.value = true;
            form.reset();
        },
    });
}

function close() {
    closeJoinModal();
    submitted.value = false;
    form.clearErrors();
}
</script>

<template>
    <UiDialog
        :open="joinModalOpen"
        hide-header
        max-width-class="max-w-2xl"
        content-class="p-0 overflow-hidden rounded-none"
        @update:open="
            (v) => {
                if (!v) close();
            }
        "
    >
        <!-- Header -->
        <div
            class="flex items-start justify-between gap-4 border-b border-white/10 px-6 pt-7 pb-5 sm:px-8"
        >
            <div>
                <p
                    class="flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                >
                    <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
                    {{ modal.eyebrow }}
                </p>
                <h2
                    class="mt-2 font-heading text-3xl font-bold tracking-wide text-cream uppercase sm:text-4xl"
                >
                    {{ modal.title }}
                </h2>
                <p
                    class="mt-2 text-xs leading-relaxed text-white/60 sm:text-sm"
                >
                    {{ modal.subtitle }}
                </p>
            </div>

            <button
                type="button"
                class="shrink-0 cursor-pointer border border-white/10 p-2 text-white/50 transition hover:border-gold/50 hover:text-gold"
                aria-label="Tutup modal"
                @click="close"
            >
                <X class="h-5 w-5" aria-hidden="true" />
            </button>
        </div>

        <div
            class="flex border-b border-white/10 text-[11px] tracking-[.2em] uppercase"
            role="tablist"
        >
            <button
                v-for="tab in [
                    { id: 'info', label: 'Persyaratan', icon: BookOpen },
                    { id: 'form', label: 'Daftar Online', icon: UserPlus },
                ] as const"
                :key="tab.id"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab.id"
                :class="[
                    'flex flex-1 cursor-pointer items-center justify-center gap-2 py-3.5 transition',
                    activeTab === tab.id
                        ? 'border-b-2 border-gold text-gold'
                        : 'text-white/55 hover:text-cream',
                ]"
                @click="activeTab = tab.id"
            >
                <component
                    :is="tab.icon"
                    class="h-3.5 w-3.5"
                    aria-hidden="true"
                />
                {{ tab.label }}
            </button>
        </div>

        <div v-if="activeTab === 'form'" class="bg-dark/40 px-6 py-6 sm:px-8">
            <div v-if="submitted" class="py-8 text-center" role="status">
                <Check class="mx-auto h-10 w-10 text-gold" aria-hidden="true" />
                <p class="mt-4 font-heading text-2xl text-cream uppercase">
                    Lamaran terkirim
                </p>
                <p class="mt-2 text-sm text-white/60">
                    Gabung server Discord dan grup WhatsApp di bawah ini agar
                    High Command bisa menghubungi Anda.
                </p>
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    <a
                        v-if="modal.discordUrl"
                        :href="modal.discordUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex flex-1 items-center justify-center gap-2.5 bg-gold px-6 py-4 text-xs font-bold tracking-[.18em] text-dark uppercase transition hover:bg-cream"
                    >
                        <ExternalLink class="h-4 w-4" aria-hidden="true" />
                        <span>{{ modal.discordLabel }}</span>
                    </a>
                    <a
                        v-if="modal.whatsappUrl"
                        :href="modal.whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex flex-1 items-center justify-center gap-2.5 border border-gold/60 px-6 py-4 text-xs font-bold tracking-[.18em] text-gold uppercase transition hover:bg-gold hover:text-dark"
                    >
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                        <span>{{ modal.whatsappLabel }}</span>
                    </a>
                </div>
            </div>

            <form v-else class="space-y-4" @submit.prevent="submit">
                <!-- Honeypot for bots; hidden from people and screen readers. -->
                <input
                    v-model="form.hp_check"
                    type="text"
                    name="website"
                    tabindex="-1"
                    autocomplete="off"
                    aria-hidden="true"
                    class="absolute -left-[9999px] h-0 w-0 opacity-0"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel for="apply-ic">Nama IC *</UiLabel>
                        <UiInput
                            id="apply-ic"
                            v-model="form.ic_name"
                            required
                            maxlength="80"
                        />
                    </div>
                    <div>
                        <UiLabel for="apply-discord"
                            >Username Discord *</UiLabel
                        >
                        <UiInput
                            id="apply-discord"
                            v-model="form.discord_tag"
                            required
                            maxlength="80"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <UiLabel for="apply-wa"
                            >WhatsApp OOC * (untuk invite grup)</UiLabel
                        >
                        <UiInput
                            id="apply-wa"
                            v-model="form.whatsapp"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            required
                            maxlength="20"
                            placeholder="0812 3456 7890"
                        />
                    </div>
                    <div>
                        <UiLabel for="apply-age">Umur OOC</UiLabel>
                        <UiInput
                            id="apply-age"
                            v-model="form.ooc_age"
                            type="number"
                            min="10"
                            max="99"
                        />
                    </div>
                    <div>
                        <UiLabel for="apply-hours">Jam Aktif</UiLabel>
                        <UiInput
                            id="apply-hours"
                            v-model="form.active_hours"
                            maxlength="120"
                            placeholder="19:00 - 23:00 WIB"
                        />
                    </div>
                </div>
                <div>
                    <UiLabel for="apply-exp">Pengalaman Roleplay</UiLabel>
                    <UiTextarea
                        id="apply-exp"
                        v-model="form.rp_experience"
                        rows="2"
                        maxlength="1000"
                    />
                </div>
                <div>
                    <UiLabel for="apply-reason">Alasan Bergabung *</UiLabel>
                    <UiTextarea
                        id="apply-reason"
                        v-model="form.reason"
                        rows="3"
                        required
                        maxlength="2000"
                    />
                </div>

                <p
                    v-if="Object.keys(form.errors).length"
                    role="alert"
                    class="border border-red-500/40 bg-red-950/40 px-3 py-2 text-xs text-red-200"
                >
                    {{ Object.values(form.errors)[0] }}
                </p>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex w-full cursor-pointer items-center justify-center gap-2.5 bg-gold px-6 py-4 text-xs font-bold tracking-[.18em] text-dark uppercase transition hover:bg-cream disabled:opacity-60"
                >
                    <Send class="h-4 w-4" aria-hidden="true" />
                    {{ form.processing ? 'Mengirim...' : 'Kirim Lamaran' }}
                </button>
            </form>
        </div>

        <template v-else>
            <!-- Requirements List -->
            <div class="bg-dark/40 px-6 py-6 sm:px-8">
                <p class="mb-4 text-[10px] tracking-[.3em] text-gold uppercase">
                    {{ modal.requirementsTitle }}
                </p>

                <ul
                    class="grid max-h-[45vh] gap-2.5 overflow-y-auto pr-1 sm:grid-cols-2"
                >
                    <li
                        v-for="(req, idx) in modal.requirements"
                        :key="idx"
                        class="flex items-start gap-2.5 border border-white/5 bg-surface2/80 px-3.5 py-2.5 text-xs leading-relaxed text-cream/90"
                    >
                        <Check
                            class="mt-0.5 h-4 w-4 shrink-0 text-gold"
                            aria-hidden="true"
                        />
                        <span>{{ req }}</span>
                    </li>
                </ul>
            </div>

            <!-- Action Buttons: Discord & WhatsApp -->
            <div
                class="flex flex-col gap-3 border-t border-white/10 px-6 py-6 sm:flex-row sm:px-8"
            >
                <a
                    :href="modal.discordUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex flex-1 items-center justify-center gap-2.5 bg-gold px-6 py-4 text-xs font-bold tracking-[.18em] text-dark uppercase transition hover:bg-cream"
                >
                    <ExternalLink class="h-4 w-4" aria-hidden="true" />
                    <span>{{ modal.discordLabel }}</span>
                </a>

                <a
                    :href="modal.whatsappUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex flex-1 items-center justify-center gap-2.5 border border-gold/60 px-6 py-4 text-xs font-bold tracking-[.18em] text-gold uppercase transition hover:bg-gold hover:text-dark"
                >
                    <MessageCircle class="h-4 w-4" aria-hidden="true" />
                    <span>{{ modal.whatsappLabel }}</span>
                </a>
            </div>
        </template>
    </UiDialog>
</template>
