<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BookImage,
    BookOpen,
    ChevronDown,
    Compass,
    Home,
    Images,
    CalendarOff,
    Landmark,
    Layers,
    ListChecks,
    MapPin,
    Menu,
    Package,
    PenLine,
    ScrollText,
    Shield,
    Users,
    Wallet,
    X,
    LogIn,
} from 'lucide-vue-next';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { showLogin } from '@/actions/App/Http/Controllers/Admin/AuthController';
import { index as galleryIndex } from '@/actions/App/Http/Controllers/GalleryController';
import { index as homeIndex } from '@/actions/App/Http/Controllers/HomeController';
import { show as icStory } from '@/actions/App/Http/Controllers/IcStoryController';
import { index as membersIndex } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import {
    rules as rulesPage,
    structure as structurePage,
} from '@/actions/App/Http/Controllers/OrganizationPageController';
import { create as leave } from '@/actions/App/Http/Controllers/LeaveController';
import { show as profile } from '@/actions/App/Http/Controllers/ProfileController';
import { index as storiesIndex } from '@/actions/App/Http/Controllers/StoryController';
import {
    cash as treasuryCash,
    deposits as treasuryDeposits,
    index as treasuryIndex,
    inventory as treasuryInventory,
} from '@/actions/App/Http/Controllers/TreasuryController';
import UiSheet from '@/components/ui/UiSheet.vue';
import { useJoinModal } from '@/composables/useJoinModal';

const page = usePage();
const { openJoinModal } = useJoinModal();
const mobileOpen = ref(false);
const isScrolled = ref(false);

const brand = computed(() => page.props.site.brand);
const isMember = computed(() => page.props.auth?.user?.isMember ?? false);
const isGuest = computed(() => !page.props.auth?.user);
const currentPath = computed(() => page.url.split('?')[0].split('#')[0]);
const isHome = computed(() => currentPath.value === homeIndex.url());

const navSections = [
    { id: 'identity', label: 'Identity', icon: Compass },
    { id: 'story', label: 'Our Story', icon: BookOpen },
    { id: 'command', label: 'High Command', icon: Shield },
    { id: 'territory', label: 'Territory', icon: MapPin },
] as const;

// Grouped so new pages do not widen the desktop bar.
const pageGroups = [
    {
        label: 'Organisasi',
        links: [
            {
                href: structurePage.url(),
                label: 'Divisi & Jabatan',
                icon: Layers,
            },
            { href: membersIndex.url(), label: 'Members', icon: Users },
            {
                href: rulesPage.url(),
                label: 'Rules & Protocol',
                icon: ScrollText,
            },
        ],
    },
    {
        label: 'Media',
        links: [
            { href: galleryIndex.url(), label: 'Galeri', icon: Images },
            {
                href: storiesIndex.url(),
                label: 'SSRP Stories',
                icon: BookImage,
            },
            { href: icStory.url(), label: 'IC Story Generator', icon: PenLine },
        ],
    },
    {
        label: 'Kas',
        links: [
            {
                href: treasuryIndex.url(),
                label: 'Dashboard Kas',
                icon: Landmark,
            },
            {
                href: treasuryDeposits.url(),
                label: 'Setoran Mingguan',
                icon: ListChecks,
            },
            { href: treasuryCash.url(), label: 'Arus Kas', icon: Wallet },
            {
                href: treasuryInventory.url(),
                label: 'Inventaris',
                icon: Package,
            },
        ],
    },
] as const;

const isActive = (href: string) =>
    currentPath.value === href ||
    // The other treasury pages have their own link.
    (href !== treasuryIndex.url() && currentPath.value.startsWith(`${href}/`));

function handleScroll() {
    isScrolled.value = window.scrollY > 24;
}

function scrollToSectionWhenReady(sectionId: string, attempts = 0) {
    const el = document.getElementById(sectionId);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return;
    }

    if (attempts < 20) {
        window.setTimeout(
            () => scrollToSectionWhenReady(sectionId, attempts + 1),
            50,
        );
    }
}

function navigateToSection(event: MouseEvent, sectionId: string) {
    event.preventDefault();
    const wasMobileOpen = mobileOpen.value;
    mobileOpen.value = false;

    const targetHash = `#${sectionId}`;

    if (isHome.value) {
        window.history.replaceState(
            null,
            '',
            `${homeIndex.url()}${targetHash}`,
        );
        window.setTimeout(
            () => scrollToSectionWhenReady(sectionId),
            wasMobileOpen ? 80 : 0,
        );
        return;
    }

    router.visit(`${homeIndex.url()}${targetHash}`, {
        onFinish: () => {
            window.setTimeout(() => scrollToSectionWhenReady(sectionId), 60);
        },
    });
}

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', handleScroll);
});

watch(
    () => page.url,
    () => {
        mobileOpen.value = false;
    },
);

function handleJoinClick() {
    mobileOpen.value = false;
    openJoinModal();
}
</script>

<template>
    <header
        :class="[
            'inset-x-0 z-40 transition-all duration-300',
            isHome
                ? [
                      'fixed top-0',
                      isScrolled
                          ? 'border-b border-white/10 bg-dark/90 shadow-lg backdrop-blur-md'
                          : 'border-b border-transparent bg-transparent',
                  ]
                : 'sticky top-0 border-b border-white/5 bg-dark/95 backdrop-blur-md',
        ]"
    >
        <nav
            aria-label="Primary Navigation"
            class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:h-18 sm:px-6 lg:px-8"
        >
            <Link
                :href="homeIndex.url()"
                prefetch
                class="flex shrink-0 items-center gap-2.5 focus-visible:outline-gold"
                :aria-label="`${brand.name} Home`"
            >
                <img
                    src="/images/logo-text.webp"
                    :alt="brand.name"
                    width="1366"
                    height="550"
                    class="h-10 w-auto drop-shadow-[0_2px_8px_rgba(0,0,0,0.75)] sm:h-12 lg:h-14"
                />
            </Link>

            <!-- Desktop Navigation -->
            <div
                class="hidden items-center gap-6 text-[11px] tracking-[.18em] text-white/65 uppercase lg:flex lg:gap-7"
            >
                <DropdownMenuRoot :modal="false">
                    <DropdownMenuTrigger
                        class="flex cursor-pointer items-center gap-1.5 py-2 tracking-[.18em] uppercase transition outline-none hover:text-gold data-[state=open]:text-gold"
                    >
                        Profil
                        <ChevronDown class="h-3 w-3" aria-hidden="true" />
                    </DropdownMenuTrigger>
                    <DropdownMenuPortal>
                        <DropdownMenuContent
                            :side-offset="8"
                            align="center"
                            class="nav-dropdown z-50 min-w-48 border border-gold/25 bg-surface py-1.5 text-[11px] tracking-[.18em] uppercase shadow-2xl"
                        >
                            <DropdownMenuItem
                                v-for="item in navSections"
                                :key="item.id"
                                as-child
                            >
                                <a
                                    :href="`${homeIndex.url()}#${item.id}`"
                                    class="block cursor-pointer px-4 py-2.5 whitespace-nowrap text-white/75 transition outline-none data-[highlighted]:bg-gold/15 data-[highlighted]:text-gold"
                                    @click="navigateToSection($event, item.id)"
                                >
                                    {{ item.label }}
                                </a>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenuPortal>
                </DropdownMenuRoot>

                <DropdownMenuRoot
                    v-for="group in pageGroups"
                    :key="group.label"
                    :modal="false"
                >
                    <DropdownMenuTrigger
                        :class="[
                            'flex cursor-pointer items-center gap-1.5 py-2 tracking-[.18em] uppercase transition outline-none hover:text-gold data-[state=open]:text-gold',
                            group.links.some((l) => isActive(l.href))
                                ? 'font-semibold text-gold'
                                : '',
                        ]"
                    >
                        {{ group.label }}
                        <ChevronDown class="h-3 w-3" aria-hidden="true" />
                    </DropdownMenuTrigger>
                    <DropdownMenuPortal>
                        <DropdownMenuContent
                            :side-offset="8"
                            align="center"
                            class="nav-dropdown z-50 min-w-48 border border-gold/25 bg-surface py-1.5 text-[11px] tracking-[.18em] uppercase shadow-2xl"
                        >
                            <DropdownMenuItem
                                v-for="link in group.links"
                                :key="link.href"
                                as-child
                            >
                                <Link
                                    :href="link.href"
                                    prefetch
                                    :class="[
                                        'flex items-center gap-2.5 px-4 py-2.5 whitespace-nowrap transition outline-none data-[highlighted]:bg-gold/15 data-[highlighted]:text-gold',
                                        isActive(link.href)
                                            ? 'text-gold'
                                            : 'text-white/75',
                                    ]"
                                >
                                    <component
                                        :is="link.icon"
                                        class="h-3.5 w-3.5 text-gold/70"
                                        aria-hidden="true"
                                    />
                                    {{ link.label }}
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenuPortal>
                </DropdownMenuRoot>

                <Link
                    v-if="isGuest"
                    :href="showLogin.url()"
                    :class="[
                        'flex items-center gap-1.5 py-2 transition hover:text-gold',
                        isActive(showLogin.url())
                            ? 'font-semibold text-gold'
                            : '',
                    ]"
                >
                    <LogIn class="h-3.5 w-3.5" aria-hidden="true" />
                    Login Anggota
                </Link>
            </div>

            <div class="flex shrink-0 items-center gap-2.5">
                <Link
                    v-if="isMember"
                    :href="profile.url()"
                    class="hidden text-[10px] tracking-[.18em] whitespace-nowrap text-white/70 uppercase transition hover:text-gold lg:inline-flex"
                >
                    Profil Saya
                </Link>
                <Link
                    v-if="isMember"
                    :href="leave.url()"
                    class="hidden text-[10px] tracking-[.18em] whitespace-nowrap text-white/70 uppercase transition hover:text-gold lg:inline-flex"
                >
                    Form Izin
                </Link>
                <button
                    type="button"
                    class="hidden cursor-pointer border border-gold/60 px-4 py-2 text-[10px] tracking-[.18em] whitespace-nowrap text-gold uppercase transition hover:bg-gold hover:text-dark sm:inline-flex"
                    @click="handleJoinClick"
                >
                    {{ brand.navJoinText }} ↗
                </button>

                <button
                    type="button"
                    class="cursor-pointer border border-white/15 p-2 text-cream transition hover:border-gold hover:text-gold lg:hidden"
                    :aria-expanded="mobileOpen"
                    aria-controls="mobile-nav-sidebar"
                    aria-label="Toggle navigation sidebar"
                    @click="mobileOpen = true"
                >
                    <Menu class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>
        </nav>

        <!-- Mobile Sidebar Drawer (Reka UI Sheet) -->
        <UiSheet v-model:open="mobileOpen" side="right" title="Navigasi Utama">
            <div
                class="flex h-16 items-center justify-between border-b border-white/10 px-5"
            >
                <img
                    src="/images/logo-text.webp"
                    :alt="brand.name"
                    width="1366"
                    height="550"
                    class="h-10 w-auto"
                />

                <button
                    type="button"
                    class="cursor-pointer border border-white/10 p-2 text-white/60 hover:text-gold"
                    aria-label="Tutup menu navigasi"
                    @click="mobileOpen = false"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <nav
                id="mobile-nav-sidebar"
                aria-label="Mobile Navigation"
                class="flex-1 space-y-1.5 overflow-y-auto overscroll-contain p-4 text-xs tracking-[.18em] text-white/80 uppercase"
            >
                <Link
                    :href="homeIndex.url()"
                    prefetch
                    class="flex items-center gap-3 rounded-md px-3 py-2.5 transition hover:bg-white/5 hover:text-gold"
                >
                    <Home class="h-4 w-4 text-gold" aria-hidden="true" />
                    <span>Beranda</span>
                </Link>
                <a
                    v-for="item in navSections"
                    :key="item.id"
                    :href="`${homeIndex.url()}#${item.id}`"
                    class="flex items-center gap-3 rounded-md px-3 py-2.5 transition hover:bg-white/5 hover:text-gold"
                    @click="navigateToSection($event, item.id)"
                >
                    <component
                        :is="item.icon"
                        class="h-4 w-4 text-gold"
                        aria-hidden="true"
                    />
                    <span>{{ item.label }}</span>
                </a>
                <Link
                    v-if="isGuest"
                    :href="showLogin.url()"
                    class="flex items-center gap-3 rounded-md px-3 py-2.5 transition hover:bg-white/5 hover:text-gold"
                >
                    <LogIn class="h-4 w-4 text-gold" aria-hidden="true" />
                    <span>Login Anggota</span>
                </Link>
                <Link
                    v-if="isMember"
                    :href="profile.url()"
                    class="flex items-center gap-3 rounded-md px-3 py-2.5 transition hover:bg-white/5 hover:text-gold"
                >
                    <Users class="h-4 w-4 text-gold" aria-hidden="true" />
                    <span>Profil Saya</span>
                </Link>
                <Link
                    v-if="isMember"
                    :href="leave.url()"
                    class="flex items-center gap-3 rounded-md px-3 py-2.5 transition hover:bg-white/5 hover:text-gold"
                >
                    <CalendarOff class="h-4 w-4 text-gold" aria-hidden="true" />
                    <span>Form Izin</span>
                </Link>
                <template v-for="group in pageGroups" :key="group.label">
                    <p
                        class="px-3 pt-4 pb-1 text-[9px] tracking-[.3em] text-white/35"
                    >
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="link in group.links"
                        :key="link.href"
                        :href="link.href"
                        prefetch
                        :class="[
                            'flex items-center gap-3 rounded-md px-3 py-2.5 transition hover:bg-white/5 hover:text-gold',
                            isActive(link.href)
                                ? 'bg-gold/15 font-semibold text-gold'
                                : '',
                        ]"
                    >
                        <component
                            :is="link.icon"
                            class="h-4 w-4 text-gold"
                            aria-hidden="true"
                        />
                        <span>{{ link.label }}</span>
                    </Link>
                </template>
            </nav>

            <div class="border-t border-white/10 p-4">
                <button
                    type="button"
                    class="w-full cursor-pointer bg-gold px-5 py-3.5 text-[11px] font-bold tracking-[.2em] text-dark uppercase transition hover:bg-cream"
                    @click="handleJoinClick"
                >
                    {{ brand.navJoinText }} ↗
                </button>
            </div>
        </UiSheet>
    </header>
</template>
