<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { logout } from '@/actions/App/Http/Controllers/Admin/AuthController';
import { index as panelIndex } from '@/actions/App/Http/Controllers/Admin/GalleryController';
import { show as publicProfile } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import {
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

defineOptions({ layout: AppLayout });

const props = defineProps<{
    member: Pick<
        Member,
        'id' | 'ic_name' | 'avatar_url' | 'bio' | 'rank' | 'division'
    >;
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const page = usePage();
const preview = ref('');
const fileInput = ref<HTMLInputElement | null>(null);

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

    <main class="mx-auto w-full max-w-2xl space-y-8 px-4 py-12 sm:px-6">
        <header>
            <p class="text-[10px] tracking-[.35em] text-gold uppercase">
                {{ member.rank }} · {{ member.division }}
            </p>
            <h1 class="mt-2 font-heading text-4xl font-bold uppercase">
                Profil <span class="text-gold">Saya.</span>
            </h1>
            <div
                class="mt-3 flex gap-4 text-[11px] tracking-[.2em] text-white/60 uppercase"
            >
                <Link
                    :href="publicProfile.url(member.id)"
                    class="hover:text-gold"
                >
                    Lihat profil publik
                </Link>
                <Link
                    v-if="page.props.auth?.user?.role === 'officer'"
                    :href="panelIndex.url()"
                    class="hover:text-gold"
                >
                    Panel officer
                </Link>
                <Link
                    :href="logout.url()"
                    method="post"
                    as="button"
                    class="cursor-pointer tracking-[.2em] uppercase hover:text-red-300"
                >
                    Keluar
                </Link>
            </div>
        </header>

        <UiCard class="p-6">
            <form class="space-y-5" @submit.prevent="saveProfile">
                <div class="flex items-center gap-4">
                    <img
                        :src="preview || member.avatar_url"
                        :alt="`Foto ${member.ic_name}`"
                        class="h-28 w-24 shrink-0 border border-gold/25 bg-dark object-cover"
                    />
                    <div class="min-w-0">
                        <UiLabel for="profile-avatar">Foto karakter</UiLabel>
                        <input
                            id="profile-avatar"
                            ref="fileInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/avif"
                            class="w-full text-xs text-white/60"
                            @change="pickAvatar"
                        />
                        <p
                            v-if="form.errors.avatar"
                            role="alert"
                            class="mt-1 text-xs text-red-400"
                        >
                            {{ form.errors.avatar }}
                        </p>
                    </div>
                </div>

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
                    <UiLabel for="profile-bio">Bio (Markdown)</UiLabel>
                    <UiTextarea
                        id="profile-bio"
                        v-model="form.bio"
                        rows="14"
                        maxlength="20000"
                    />
                    <p
                        v-if="form.errors.bio"
                        role="alert"
                        class="mt-1 text-xs text-red-400"
                    >
                        {{ form.errors.bio }}
                    </p>
                </div>

                <UiButton type="submit" :disabled="form.processing">
                    Simpan Profil
                </UiButton>
            </form>
        </UiCard>

        <UiCard class="p-6">
            <form class="space-y-4" @submit.prevent="savePassword">
                <h2 class="font-heading text-2xl text-gold uppercase">
                    Ganti Password
                </h2>
                <div>
                    <UiLabel for="password-current">Password lama</UiLabel>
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
                <div>
                    <UiLabel for="password-new">Password baru</UiLabel>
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
                <UiButton type="submit" :disabled="passwordForm.processing">
                    Ganti Password
                </UiButton>
            </form>
        </UiCard>
    </main>
</template>
