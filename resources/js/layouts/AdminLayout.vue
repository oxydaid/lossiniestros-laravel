<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarOff,
    DatabaseBackup,
    ExternalLink,
    LayoutDashboard,
    ListChecks,
    BookOpen,
    FileEdit,
    Globe,
    Images,
    Layers,
    LogOut,
    Megaphone,
    Plug,
    Menu,
    Package,
    UserCog,
    UserPlus,
    Users,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { logout } from '@/actions/App/Http/Controllers/Admin/AuthController';
import { index as backupIndex } from '@/actions/App/Http/Controllers/Admin/BackupController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import {
    editContent,
    editSeo,
} from '@/actions/App/Http/Controllers/Admin/ContentController';
import { index as announcementsIndex } from '@/actions/App/Http/Controllers/Admin/AnnouncementController';
import { index as galleryIndex } from '@/actions/App/Http/Controllers/Admin/GalleryController';
import IntegrationController from '@/actions/App/Http/Controllers/Admin/IntegrationController';
import { index as leavesIndex } from '@/actions/App/Http/Controllers/Admin/LeaveController';
import { index as membersIndex } from '@/actions/App/Http/Controllers/Admin/MemberController';
import { index as organizationIndex } from '@/actions/App/Http/Controllers/Admin/OrganizationController';
import { index as recruitmentIndex } from '@/actions/App/Http/Controllers/Admin/RecruitmentController';
import { index as storiesIndex } from '@/actions/App/Http/Controllers/Admin/StoryController';
import {
    cash as treasuryCash,
    inventory as treasuryInventory,
} from '@/actions/App/Http/Controllers/Admin/TreasuryTransactionController';
import { index as weeksIndex } from '@/actions/App/Http/Controllers/Admin/TreasuryWeekController';
import { index as usersIndex } from '@/actions/App/Http/Controllers/Admin/UserController';
import { index as homeIndex } from '@/actions/App/Http/Controllers/HomeController';
import { show as profile } from '@/actions/App/Http/Controllers/ProfileController';
import ToastContainer from '@/components/common/ToastContainer.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiSheet from '@/components/ui/UiSheet.vue';
import { useToast } from '@/composables/useToast';

const page = usePage();
const toast = useToast();

const sidebarOpen = ref(false);

const allNavGroups = [
    {
        label: 'Utama',
        items: [
            {
                href: DashboardController.url(),
                label: 'Dashboard',
                icon: LayoutDashboard,
            },
        ],
    },
    {
        label: 'Kas & Inventaris',
        items: [
            {
                href: weeksIndex.url(),
                label: 'Setoran Mingguan',
                icon: ListChecks,
            },
            { href: treasuryCash.url(), label: 'Arus Kas', icon: Wallet },
            {
                href: treasuryInventory.url(),
                label: 'Arus Inventaris',
                icon: Package,
            },
        ],
    },
    {
        label: 'Anggota',
        items: [
            {
                href: membersIndex.url(),
                label: 'Manajemen Anggota',
                icon: Users,
            },
            {
                href: organizationIndex.url(),
                label: 'Divisi & Jabatan',
                icon: Layers,
            },
            {
                href: recruitmentIndex.url(),
                label: 'Pelamar Rekrutmen',
                icon: UserPlus,
            },
            {
                href: leavesIndex.url(),
                label: 'Riwayat Izin',
                icon: CalendarOff,
            },
        ],
    },
    {
        label: 'Konten',
        items: [
            {
                href: editContent.url(),
                label: 'Konten & Gambar',
                icon: FileEdit,
            },
            {
                href: announcementsIndex.url(),
                label: 'Pengumuman',
                icon: Megaphone,
            },
            { href: galleryIndex.url(), label: 'Galeri Foto', icon: Images },
            { href: storiesIndex.url(), label: 'Cerita SSRP', icon: BookOpen },
            { href: editSeo.url(), label: 'SEO & Open Graph', icon: Globe },
        ],
    },
    {
        label: 'Integrasi',
        items: [
            {
                href: IntegrationController.url(),
                label: 'Discord & WhatsApp',
                icon: Plug,
            },
        ],
    },
    {
        label: 'Sistem',
        items: [
            {
                href: usersIndex.url(),
                label: 'Manajemen User',
                icon: UserCog,
            },
            {
                href: backupIndex.url(),
                label: 'Backup & Restore',
                icon: DatabaseBackup,
            },
        ],
    },
];

const authorPages: string[] = [galleryIndex.url(), storiesIndex.url()];
const pagesByRole: Record<string, string[]> = {
    author: authorPages,
    officer: [
        ...authorPages,
        weeksIndex.url(),
        treasuryCash.url(),
        treasuryInventory.url(),
        recruitmentIndex.url(),
        leavesIndex.url(),
        announcementsIndex.url(),
    ],
};
const navGroups = computed(() => {
    const allowed = pagesByRole[page.props.auth?.user?.role ?? ''];
    return allowed
        ? allNavGroups
              .map((group) => ({
                  ...group,
                  items: group.items.filter((item) =>
                      allowed.includes(item.href),
                  ),
              }))
              .filter((group) => group.items.length)
        : allNavGroups;
});

const currentPath = computed(() => page.url.split('?')[0]);
const storageMode = computed(() => page.props.auth?.storageMode);
const currentUser = computed(() => page.props.auth?.user);

const currentTitle = computed(() => {
    const found = navGroups.value
        .flatMap((group) => group.items)
        .find((item) => currentPath.value.startsWith(item.href));
    return found?.label ?? 'Admin Dashboard';
});

watch(
    () => page.props.flash?.toast,
    (flashToast) => {
        if (flashToast?.message) {
            toast.show(flashToast.message, flashToast.type ?? 'info');
        }
    },
    { immediate: true },
);

watch(
    () => page.url,
    () => {
        sidebarOpen.value = false;
    },
);

function handleLogout() {
    sidebarOpen.value = false;
    router.post(logout.url());
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-dark text-cream md:flex-row">
        <!-- Desktop Persistent Left Sidebar -->
        <aside
            class="z-30 hidden border-r border-white/10 bg-surface md:fixed md:inset-y-0 md:flex md:w-64 md:flex-col"
        >
            <div
                class="flex h-18 items-center gap-3 border-b border-white/10 px-5"
            >
                <img
                    :src="
                        page.props.site.brand.logoUrl || '/images/emblem.webp'
                    "
                    :alt="page.props.site.brand.name"
                    class="h-8 w-auto object-contain"
                />
                <div class="min-w-0">
                    <p
                        class="font-heading text-lg leading-tight font-bold tracking-wider uppercase"
                    >
                        ADMIN <span class="text-gold">PANEL</span>
                    </p>
                    <p
                        v-if="storageMode"
                        class="truncate text-[9px] tracking-wider text-white/45 uppercase"
                    >
                        {{ storageMode.database }} · {{ storageMode.media }}
                    </p>
                </div>
            </div>

            <nav
                aria-label="Admin Navigation"
                class="flex-1 overflow-y-auto overscroll-contain p-3"
            >
                <div v-for="group in navGroups" :key="group.label">
                    <p
                        class="px-3.5 pt-3 pb-1 text-[9px] tracking-[.25em] text-white/40 uppercase"
                    >
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        prefetch
                        :class="[
                            'flex w-full items-center gap-3 rounded-md px-3.5 py-2.5 text-xs font-medium tracking-wider uppercase transition',
                            currentPath.startsWith(item.href)
                                ? 'bg-gold font-bold text-dark'
                                : 'text-white/65 hover:bg-white/5 hover:text-cream',
                        ]"
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </Link>
                </div>
            </nav>

            <div class="space-y-2 border-t border-white/10 p-3">
                <p
                    v-if="currentUser"
                    class="truncate px-1 text-[10px] text-white/45"
                >
                    Signed in as
                    <span class="font-medium text-gold">{{
                        currentUser.name
                    }}</span>
                </p>

                <Link
                    v-if="page.props.auth?.user?.isMember"
                    :href="profile.url()"
                    class="inline-flex w-full items-center justify-center rounded-md border border-white/15 px-3 py-2 text-[11px] tracking-wider text-white/75 uppercase transition hover:border-gold hover:text-gold"
                >
                    Profil Saya
                </Link>

                <Link
                    :href="homeIndex.url()"
                    prefetch
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-white/15 px-3 py-2 text-[11px] tracking-wider text-white/75 uppercase transition hover:border-gold hover:text-gold"
                >
                    <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Lihat Web</span>
                </Link>

                <UiButton
                    variant="outline"
                    size="sm"
                    class="w-full border-red-500/40 text-red-300 hover:bg-red-950/50 hover:text-red-200"
                    @click="handleLogout"
                >
                    <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Logout</span>
                </UiButton>
            </div>
        </aside>

        <!-- Mobile Top Header -->
        <header
            class="sticky top-0 z-30 border-b border-white/10 bg-surface md:hidden"
        >
            <div class="flex h-16 items-center justify-between gap-3 px-4">
                <div class="flex min-w-0 items-center gap-2.5">
                    <UiButton
                        variant="outline"
                        size="icon"
                        class="shrink-0"
                        aria-label="Buka menu sidebar admin"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="h-4 w-4" />
                    </UiButton>
                    <div class="min-w-0">
                        <h1
                            class="truncate font-heading text-xl leading-tight font-bold tracking-wider uppercase"
                        >
                            ADMIN <span class="text-gold">DASHBOARD</span>
                        </h1>
                        <p
                            class="truncate text-[10px] tracking-wider text-white/45 uppercase"
                        >
                            {{ currentTitle }}
                        </p>
                    </div>
                </div>

                <Link
                    :href="homeIndex.url()"
                    prefetch
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-white/15 px-3 py-1.5 text-[10px] tracking-wider text-white/75 uppercase hover:border-gold hover:text-gold"
                >
                    <ExternalLink class="h-3 w-3" aria-hidden="true" />
                    <span>Web</span>
                </Link>
            </div>
        </header>

        <!-- Mobile Sidebar Drawer (Reka UI Sheet) -->
        <UiSheet
            v-model:open="sidebarOpen"
            side="left"
            title="Admin Navigation"
        >
            <div
                class="flex h-16 items-center justify-between border-b border-white/10 px-4"
            >
                <div class="flex items-center gap-2.5">
                    <img
                        :src="
                            page.props.site.brand.logoUrl ||
                            '/images/emblem.webp'
                        "
                        :alt="page.props.site.brand.name"
                        class="h-8 w-auto object-contain"
                    />
                    <span
                        class="font-heading text-lg font-bold text-gold uppercase"
                        >Admin</span
                    >
                </div>
                <UiButton
                    variant="ghost"
                    size="icon"
                    aria-label="Tutup sidebar"
                    @click="sidebarOpen = false"
                >
                    <X class="h-4 w-4" />
                </UiButton>
            </div>

            <nav
                aria-label="Mobile Admin Navigation"
                class="flex-1 overflow-y-auto overscroll-contain p-3"
            >
                <div v-for="group in navGroups" :key="group.label">
                    <p
                        class="px-3.5 pt-3 pb-1 text-[9px] tracking-[.25em] text-white/40 uppercase"
                    >
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        prefetch
                        :class="[
                            'flex w-full items-center gap-3 rounded-md px-3.5 py-3 text-xs font-medium tracking-wider uppercase transition',
                            currentPath.startsWith(item.href)
                                ? 'bg-gold font-bold text-dark'
                                : 'text-white/75 hover:bg-white/5 hover:text-cream',
                        ]"
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </Link>
                </div>
            </nav>

            <div class="space-y-2.5 border-t border-white/10 p-4">
                <p
                    v-if="storageMode"
                    class="text-[10px] tracking-wider text-white/40 uppercase"
                >
                    DB: {{ storageMode.database }} · Storage:
                    {{ storageMode.media }}
                </p>
                <UiButton
                    variant="outline"
                    class="w-full border-red-500/40 text-red-300 hover:bg-red-950/50"
                    @click="handleLogout"
                >
                    <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Logout</span>
                </UiButton>
            </div>
        </UiSheet>

        <!-- Main Content Area -->
        <main class="min-w-0 flex-1 md:pl-64">
            <div
                class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
            >
                <div
                    class="hidden items-center justify-between border-b border-white/10 pb-4 md:flex"
                >
                    <div>
                        <h1
                            class="font-heading text-3xl font-bold tracking-wide uppercase"
                        >
                            {{ currentTitle }}
                        </h1>
                        <p class="mt-0.5 text-xs text-white/45">
                            Perubahan tersimpan langsung ke database dan tampil
                            secara dinamis di website.
                        </p>
                    </div>
                </div>

                <slot />
            </div>
        </main>

        <ToastContainer />
    </div>
</template>
