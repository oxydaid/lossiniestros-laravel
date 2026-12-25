<script setup lang="ts">
import { Link, router, useForm, useHttp, usePage } from '@inertiajs/vue3';
import {
    CalendarOff,
    Camera,
    ExternalLink,
    KeyRound,
    LogOut,
    Shield,
    Sparkles,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { logout } from '@/actions/App/Http/Controllers/Admin/AuthController';
import { index as panelIndex } from '@/actions/App/Http/Controllers/Admin/GalleryController';
import { show as publicProfile } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import { create as leave } from '@/actions/App/Http/Controllers/LeaveController';
import {
    tidyBio,
    update,
    updatePassword,
} from '@/actions/App/Http/Controllers/ProfileController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Member, SeoMetaPayload } from '@/types/content';
import { prepareImageForUpload } from '@/utils/imageCompress';
import { renderSafeMarkdown } from '@/utils/markdown';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    member: Pick<
        Member,
        'id' | 'ic_name' | 'avatar_url' | 'bio' | 'rank' | 'division'
    >;
    tidyQuota: { remaining: number; max: number };
    tidyAvailable: boolean;
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const page = usePage();
const preview = ref('');
const fileInput = ref<HTMLInputElement | null>(null);
const bioTab = ref<'edit' | 'preview'>('edit');

const form = useForm<{ ic_name: string; bio: string; avatar: File | null }>({
    ic_name: props.member.ic_name,
    bio: props.member.bio ?? '',
    avatar: null,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

async function pickAvatar(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;

    try {
        form.avatar = (await prepareImageForUpload(file)).file;
        URL.revokeObjectURL(preview.value);
        preview.value = URL.createObjectURL(form.avatar);
    } catch (err) {
        toast.error(
            err instanceof Error ? err.message : 'Gagal memproses foto.',
        );
    }
}

const tidy = useHttp<{ bio: string }, { markdown: string }>({ bio: '' });
const bioBeforeTidy = ref<string | null>(null);

function tidyWithAi() {
    tidy.bio = form.bio;
    tidy.submit(tidyBio(), {
        onSuccess: (response) => {
            bioBeforeTidy.value = form.bio;
            form.bio = response.markdown;
            toast.success('Bio dirapikan. Periksa lalu simpan.');
        },
        onHttpException: (response) => {
            const status = response.status;
            toast.error(
                status === 429
                    ? 'Batas merapikan hari ini tercapai. Coba lagi besok.'
                    : status === 422
                      ? (tidy.errors.bio ?? 'Bio tidak valid.')
                      : status === 502 || status === 503
                        ? JSON.parse(response.data).message
                        : 'Gagal merapikan bio. Coba lagi.',
            );
        },
        onNetworkError: () => toast.error('Koneksi bermasalah. Coba lagi.'),
        // Failed attempts count against the limit too.
        onFinish: () => router.reload({ only: ['tidyQuota'] }),
    });
}

function undoTidy() {
    if (bioBeforeTidy.value === null) return;
    form.bio = bioBeforeTidy.value;
    bioBeforeTidy.value = null;
}

const bioHtml = computed(() => renderSafeMarkdown(form.bio));

function saveProfile() {
    form.submit(update(), {
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            URL.revokeObjectURL(preview.value);
            preview.value = '';
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

function savePassword() {
    passwordForm.submit(updatePassword(), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
        <header class="mb-8">
            <p class="text-[10px] tracking-[.35em] text-gold uppercase">
                {{ member.rank }} · {{ member.division }}
            </p>
            <h1
                class="mt-2 font-heading text-4xl font-bold uppercase sm:text-5xl"
            >
                Profil <span class="text-gold">Saya.</span>
            </h1>
        </header>

        <div class="grid gap-6 lg:grid-cols-[18rem_1fr] lg:items-start">
            <!-- Identity card: sticky on desktop, on top on mobile -->
            <UiCard class="space-y-5 p-5 lg:sticky lg:top-24">
                <div class="flex flex-col items-center gap-4 text-center">
                    <button
                        type="button"
                        class="group relative h-44 w-36 cursor-pointer overflow-hidden border border-gold/30 bg-dark focus-visible:ring-2 focus-visible:ring-gold focus-visible:outline-none"
                        aria-label="Ganti foto karakter"
                        @click="fileInput?.click()"
                    >
                        <img
                            :src="preview || member.avatar_url"
                            :alt="`Foto ${member.ic_name}`"
                            class="h-full w-full object-cover transition group-hover:scale-105"
                        />
                        <span
                            class="absolute inset-x-0 bottom-0 flex items-center justify-center gap-1.5 bg-dark/80 py-2 text-[10px] tracking-widest text-cream uppercase"
                        >
                            <Camera
                                class="h-3.5 w-3.5 text-gold"
                                aria-hidden="true"
                            />
                            Ganti foto
                        </span>
                    </button>
                    <input
                        id="profile-avatar"
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp,image/avif"
                        class="hidden"
                        @change="pickAvatar"
                    />
                    <div class="min-w-0">
                        <p class="truncate font-heading text-2xl uppercase">
                            {{ form.ic_name || member.ic_name }}
                        </p>
                        <p
                            class="text-[11px] tracking-widest text-white/50 uppercase"
                        >
                            {{ member.rank }}
                        </p>
                    </div>
                    <p v-if="form.avatar" class="text-[11px] text-gold">
                        Foto baru siap disimpan
                    </p>
                    <p
                        v-if="form.errors.avatar"
                        role="alert"
                        class="text-xs text-red-400"
                    >
                        {{ form.errors.avatar }}
                    </p>
                </div>

                <nav
                    class="grid gap-2 border-t border-white/10 pt-4 text-[11px] tracking-[.15em] uppercase"
                >
                    <Link
                        :href="publicProfile.url(member.id)"
                        class="flex items-center gap-2 rounded border border-white/10 px-3 py-2.5 text-white/70 transition hover:border-gold/50 hover:text-gold"
                    >
                        <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                        Lihat profil publik
                    </Link>
                    <Link
                        :href="leave.url()"
                        class="flex items-center gap-2 rounded border border-white/10 px-3 py-2.5 text-white/70 transition hover:border-gold/50 hover:text-gold"
                    >
                        <CalendarOff class="h-3.5 w-3.5" aria-hidden="true" />
                        Form izin
                    </Link>
                    <Link
                        v-if="
                            ['officer', 'author'].includes(
                                page.props.auth?.user?.role ?? '',
                            )
                        "
                        :href="panelIndex.url()"
                        class="flex items-center gap-2 rounded border border-white/10 px-3 py-2.5 text-white/70 transition hover:border-gold/50 hover:text-gold"
                    >
                        <Shield class="h-3.5 w-3.5" aria-hidden="true" />
                        Panel {{ page.props.auth?.user?.role }}
                    </Link>
                    <Link
                        :href="logout.url()"
                        method="post"
                        as="button"
                        class="flex cursor-pointer items-center gap-2 rounded border border-white/10 px-3 py-2.5 text-white/70 transition hover:border-red-400/50 hover:text-red-300"
                    >
                        <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                        Keluar
                    </Link>
                </nav>
            </UiCard>

            <div class="min-w-0 space-y-6">
                <UiCard class="p-5 sm:p-6">
                    <form class="space-y-5" @submit.prevent="saveProfile">
                        <h2 class="font-heading text-2xl text-gold uppercase">
                            Data Karakter
                        </h2>

                        <div>
                            <UiLabel for="profile-name">Nama IC</UiLabel>
                            <UiInput
                                id="profile-name"
                                v-model="form.ic_name"
                                required
                                maxlength="120"
                            />
                            <p
                                v-if="form.errors.ic_name"
                                role="alert"
                                class="mt-1 text-xs text-red-400"
                            >
                                {{ form.errors.ic_name }}
                            </p>
                        </div>

                        <div>
                            <div
                                class="mb-1.5 flex items-center justify-between gap-2"
                            >
                                <UiLabel for="profile-bio" class="mb-0">
                                    Bio (Markdown)
                                </UiLabel>
                                <div
                                    class="inline-flex rounded-md border border-white/15 bg-dark p-0.5 text-[10px] tracking-wider uppercase"
                                >
                                    <button
                                        v-for="tab in [
                                            'edit',
                                            'preview',
                                        ] as const"
                                        :key="tab"
                                        type="button"
                                        :class="[
                                            'cursor-pointer rounded-sm px-3 py-1 transition',
                                            bioTab === tab
                                                ? 'bg-gold font-bold text-dark'
                                                : 'text-white/60 hover:text-cream',
                                        ]"
                                        @click="bioTab = tab"
                                    >
                                        {{
                                            tab === 'edit'
                                                ? 'Tulis'
                                                : 'Pratinjau'
                                        }}
                                    </button>
                                </div>
                            </div>
                            <UiTextarea
                                v-if="bioTab === 'edit'"
                                id="profile-bio"
                                v-model="form.bio"
                                rows="14"
                                maxlength="20000"
                            />
                            <div
                                v-else
                                class="prose-cartel prose prose-sm min-h-[18rem] max-w-none rounded-md border border-white/10 bg-dark p-4 prose-invert"
                            >
                                <div v-if="bioHtml" v-html="bioHtml" />
                                <p v-else class="text-white/40">
                                    Bio masih kosong.
                                </p>
                            </div>
                            <div
                                v-if="tidyAvailable"
                                class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2"
                            >
                                <UiButton
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="
                                        tidy.processing ||
                                        !form.bio.trim() ||
                                        form.bio.length > 3000 ||
                                        !tidyQuota.remaining
                                    "
                                    @click="tidyWithAi"
                                >
                                    <Sparkles class="size-3.5" />
                                    {{
                                        tidy.processing
                                            ? 'Merapikan...'
                                            : 'Rapikan dengan AI'
                                    }}
                                </UiButton>
                                <button
                                    v-if="bioBeforeTidy !== null"
                                    type="button"
                                    class="cursor-pointer text-xs text-gold underline underline-offset-2"
                                    @click="undoTidy"
                                >
                                    Urungkan
                                </button>
                                <span class="text-[11px] text-white/50">
                                    Sisa hari ini:
                                    {{ tidyQuota.remaining }} dari
                                    {{ tidyQuota.max }} · maks. 3.000 karakter
                                </span>
                            </div>
                            <p
                                class="mt-1 text-right text-[10px] text-white/40"
                            >
                                {{ form.bio.length.toLocaleString('id-ID') }} /
                                20.000
                            </p>
                            <p
                                v-if="form.errors.bio"
                                role="alert"
                                class="mt-1 text-xs text-red-400"
                            >
                                {{ form.errors.bio }}
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <UiButton
                                type="submit"
                                class="w-full sm:w-auto"
                                :disabled="form.processing"
                            >
                                {{
                                    form.processing
                                        ? 'Menyimpan...'
                                        : 'Simpan Profil'
                                }}
                            </UiButton>
                        </div>
                    </form>
                </UiCard>

                <UiCard class="p-5 sm:p-6">
                    <form class="space-y-4" @submit.prevent="savePassword">
                        <h2
                            class="flex items-center gap-2 font-heading text-2xl text-gold uppercase"
                        >
                            <KeyRound class="h-5 w-5" aria-hidden="true" />
                            Ganti Password
                        </h2>
                        <div>
                            <UiLabel for="password-current"
                                >Password lama</UiLabel
                            >
                            <UiInput
                                id="password-current"
                                v-model="passwordForm.current_password"
                                type="password"
                                autocomplete="current-password"
                                required
                            />
                            <p
                                v-if="passwordForm.errors.current_password"
                                role="alert"
                                class="mt-1 text-xs text-red-400"
                            >
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <UiLabel for="password-new"
                                    >Password baru</UiLabel
                                >
                                <UiInput
                                    id="password-new"
                                    v-model="passwordForm.password"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                    minlength="8"
                                />
                                <p
                                    v-if="passwordForm.errors.password"
                                    role="alert"
                                    class="mt-1 text-xs text-red-400"
                                >
                                    {{ passwordForm.errors.password }}
                                </p>
                            </div>
                            <div>
                                <UiLabel for="password-confirm">
                                    Ulangi password baru
                                </UiLabel>
                                <UiInput
                                    id="password-confirm"
                                    v-model="passwordForm.password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                />
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <UiButton
                                type="submit"
                                class="w-full sm:w-auto"
                                :disabled="passwordForm.processing"
                            >
                                Ganti Password
                            </UiButton>
                        </div>
                    </form>
                </UiCard>
            </div>
        </div>
    </main>
</template>
