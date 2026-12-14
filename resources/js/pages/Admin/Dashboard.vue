<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpen, Images, UserPlus, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import { index as galleryIndex } from '@/actions/App/Http/Controllers/Admin/GalleryController';
import { index as membersIndex } from '@/actions/App/Http/Controllers/Admin/MemberController';
import { index as recruitmentIndex } from '@/actions/App/Http/Controllers/Admin/RecruitmentController';
import { index as storiesIndex } from '@/actions/App/Http/Controllers/Admin/StoryController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiCard from '@/components/ui/UiCard.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type {
    Member,
    RecruitmentApplication,
    RecruitmentStatus,
    SeoMetaPayload,
} from '@/types/content';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    stats: {
        members: Partial<Record<Member['status'], number>>;
        applications: Partial<Record<RecruitmentStatus, number>>;
        gallery: number;
        stories: number;
    };
    divisions: { division: string; total: number }[];
    latestApplications: Pick<
        RecruitmentApplication,
        'id' | 'ic_name' | 'discord_tag' | 'status' | 'created_at'
    >[];
    latestMembers: (Pick<
        Member,
        'id' | 'ic_name' | 'avatar_url' | 'rank' | 'division'
    > & { updated_at: string })[];
    seo: SeoMetaPayload;
}>();

const sum = (values: Record<string, number | undefined>) =>
    Object.values(values).reduce<number>((a, b) => a + Number(b ?? 0), 0);

const cards = computed(() => [
    {
        label: 'Anggota aktif',
        value: props.stats.members.Active ?? 0,
        hint: `${sum(props.stats.members)} total tercatat`,
        href: membersIndex.url(),
        icon: Users,
    },
    {
        label: 'Pelamar menunggu',
        value: props.stats.applications.pending ?? 0,
        hint: `${props.stats.applications.interview ?? 0} dijadwalkan interview`,
        href: recruitmentIndex.url({ query: { status: 'pending' } }),
        icon: UserPlus,
    },
    {
        label: 'Foto galeri',
        value: props.stats.gallery,
        hint: 'Dokumentasi IC',
        href: galleryIndex.url(),
        icon: Images,
    },
    {
        label: 'Cerita SSRP',
        value: props.stats.stories,
        hint: 'Arsip roleplay',
        href: storiesIndex.url(),
        icon: BookOpen,
    },
]);

const maxDivision = computed(() =>
    Math.max(1, ...props.divisions.map((d) => Number(d.total))),
);

const formatDateTime = (value: string) =>
    new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0 space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <Link v-for="card in cards" :key="card.label" :href="card.href">
                <UiCard
                    class="flex h-full items-start justify-between gap-3 p-5 transition hover:border-gold/50"
                >
                    <div>
                        <p
                            class="text-[10px] tracking-[.2em] text-white/50 uppercase"
                        >
                            {{ card.label }}
                        </p>
                        <p class="mt-2 font-heading text-4xl text-gold">
                            {{ card.value }}
                        </p>
                        <p class="mt-1 text-[11px] text-white/40">
                            {{ card.hint }}
                        </p>
                    </div>
                    <component
                        :is="card.icon"
                        class="h-5 w-5 text-gold/70"
                        aria-hidden="true"
                    />
                </UiCard>
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <UiCard class="p-5">
                <h2 class="text-[11px] tracking-[.2em] text-gold uppercase">
                    Anggota aktif per divisi
                </h2>
                <p v-if="!divisions.length" class="mt-4 text-sm text-white/45">
                    Belum ada anggota aktif.
                </p>
                <ul v-else class="mt-4 space-y-3">
                    <li v-for="row in divisions" :key="row.division">
                        <div class="flex justify-between text-xs">
                            <span class="truncate text-white/75">
                                {{ row.division || 'Tanpa divisi' }}
                            </span>
                            <span class="text-white/50">{{ row.total }}</span>
                        </div>
                        <div class="mt-1 h-1.5 bg-white/5">
                            <div
                                class="h-full bg-gold"
                                :style="{
                                    width: `${(Number(row.total) / maxDivision) * 100}%`,
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </UiCard>

            <UiCard class="p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-[11px] tracking-[.2em] text-gold uppercase">
                        Pelamar terbaru
                    </h2>
                    <Link
                        :href="recruitmentIndex.url()"
                        class="text-[10px] tracking-wider text-white/50 uppercase hover:text-gold"
                    >
                        Lihat semua
                    </Link>
                </div>
                <p
                    v-if="!latestApplications.length"
                    class="mt-4 text-sm text-white/45"
                >
                    Belum ada lamaran masuk.
                </p>
                <ul v-else class="mt-4 divide-y divide-white/5">
                    <li
                        v-for="item in latestApplications"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 py-2.5 text-sm"
                    >
                        <span class="min-w-0">
                            <span class="block truncate">{{
                                item.ic_name
                            }}</span>
                            <span
                                class="block truncate text-[11px] text-white/40"
                            >
                                {{ item.discord_tag }} ·
                                {{ formatDateTime(item.created_at) }}
                            </span>
                        </span>
                        <span
                            class="shrink-0 text-[10px] tracking-wider text-white/55 uppercase"
                        >
                            {{ item.status }}
                        </span>
                    </li>
                </ul>
            </UiCard>
        </div>

        <UiCard class="p-5">
            <h2 class="text-[11px] tracking-[.2em] text-gold uppercase">
                Profil terakhir diperbarui
            </h2>
            <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <li
                    v-for="member in latestMembers"
                    :key="member.id"
                    class="flex items-center gap-3"
                >
                    <img
                        :src="thumbUrl(member.avatar_url)"
                        :alt="member.ic_name"
                        loading="lazy"
                        class="h-10 w-10 shrink-0 object-cover"
                        @error="useOriginal($event, member.avatar_url)"
                    />
                    <span class="min-w-0 text-sm">
                        <span class="block truncate">{{ member.ic_name }}</span>
                        <span class="block truncate text-[10px] text-white/40">
                            {{ member.rank }}
                        </span>
                    </span>
                </li>
            </ul>
        </UiCard>
    </div>
</template>
