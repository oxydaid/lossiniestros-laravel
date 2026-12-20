<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { index as homeIndex } from '@/actions/App/Http/Controllers/HomeController';
import { index as galleryIndex } from '@/actions/App/Http/Controllers/GalleryController';
import { index as membersIndex } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import {
    rules as rulesPage,
    structure as structurePage,
} from '@/actions/App/Http/Controllers/OrganizationPageController';
import { index as storiesIndex } from '@/actions/App/Http/Controllers/StoryController';
import { index as adminIndex } from '@/routes/admin';

const page = usePage();
const brand = computed(() => page.props.site.brand);
const footer = computed(() => page.props.site.footer);
// Guests still need the way in to log in; signed-in members would only hit a 403.
const showAdminLink = computed(() => {
    const role = page.props.auth?.user?.role;

    return role === undefined || role === 'admin' || role === 'officer';
});
</script>

<template>
    <footer class="border-t border-white/5 bg-dark px-6 py-10 lg:px-10">
        <div v-reveal class="mx-auto max-w-7xl">
            <div
                class="flex flex-col items-center justify-between gap-7 sm:flex-row"
            >
                <Link
                    :href="homeIndex.url()"
                    prefetch
                    class="flex items-center gap-3"
                    :aria-label="`${brand.name} Home`"
                >
                    <img
                        v-if="brand.logoUrl"
                        :src="brand.logoUrl"
                        :alt="brand.name"
                        width="500"
                        height="500"
                        loading="lazy"
                        decoding="async"
                        class="h-10 w-auto object-contain"
                    />
                    <template v-else>
                        <div
                            class="flex h-10 w-10 items-center justify-center border border-gold/40"
                        >
                            <span
                                class="font-heading text-xl font-bold text-gold"
                                >{{ brand.shortName }}</span
                            >
                        </div>

                        <div>
                            <p
                                class="font-heading text-lg font-bold tracking-widest"
                            >
                                {{ brand.name }}
                            </p>
                            <p
                                class="text-[8px] tracking-[.3em] text-gold uppercase"
                            >
                                {{ brand.tagline }}
                            </p>
                        </div>
                    </template>
                </Link>

                <div class="text-center sm:text-right">
                    <p
                        class="text-[10px] tracking-[.2em] text-white/45 uppercase"
                    >
                        {{ footer.copyright }}
                    </p>
                    <p
                        class="mt-2 text-[9px] tracking-widest text-white/30 uppercase"
                    >
                        {{ footer.subtext }}
                    </p>
                </div>
            </div>

            <div
                class="mt-9 flex flex-col items-center justify-between gap-3 border-t border-white/5 pt-6 sm:flex-row"
            >
                <p class="text-[9px] tracking-widest text-white/30 uppercase">
                    {{ footer.motto }}
                </p>

                <div
                    class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 sm:justify-end"
                >
                    <Link
                        :href="membersIndex.url()"
                        prefetch
                        class="text-[9px] tracking-widest text-white/40 uppercase transition hover:text-gold"
                    >
                        Members Roster
                    </Link>
                    <Link
                        :href="structurePage.url()"
                        prefetch
                        class="text-[9px] tracking-widest text-white/40 uppercase transition hover:text-gold"
                    >
                        Divisions &amp; Ranks
                    </Link>
                    <Link
                        :href="rulesPage.url()"
                        prefetch
                        class="text-[9px] tracking-widest text-white/40 uppercase transition hover:text-gold"
                    >
                        Rules
                    </Link>
                    <Link
                        :href="galleryIndex.url()"
                        prefetch
                        class="text-[9px] tracking-widest text-white/40 uppercase transition hover:text-gold"
                    >
                        Gallery
                    </Link>
                    <Link
                        :href="storiesIndex.url()"
                        prefetch
                        class="text-[9px] tracking-widest text-white/40 uppercase transition hover:text-gold"
                    >
                        SSRP
                    </Link>
                    <Link
                        v-if="showAdminLink"
                        :href="adminIndex.url()"
                        class="text-[9px] tracking-widest text-white/25 uppercase transition hover:text-gold"
                    >
                        Admin
                    </Link>
                    <a
                        :href="footer.discordUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-[9px] tracking-widest text-gold/70 uppercase transition hover:text-gold"
                    >
                        {{ footer.discordLabel }}
                    </a>
                </div>
            </div>
        </div>
    </footer>
</template>
