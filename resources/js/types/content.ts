export type MemberStatus = 'Active' | 'Inactive' | 'Retired';

export interface Member {
    id: number;
    ic_name: string;
    avatar_url: string;
    division: string;
    rank: string;
    bio: string;
    is_high_command: boolean;
    display_order: number;
    status: MemberStatus;
}

export interface MemberPayload {
    ic_name: string;
    avatar_url: string;
    division: string;
    rank: string;
    bio: string;
    is_high_command: boolean;
    display_order: number;
    status: MemberStatus;
}

export interface DivisionItem {
    id: number;
    name: string;
    description: string;
    display_order: number;
}

export interface RankItem {
    id: number;
    name: string;
    hierarchy_level: number;
    description: string;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface IdentityStat {
    label: string;
    value: string;
    accent: boolean;
}

export interface ThemePalette {
    dark: string;
    surface: string;
    surface2: string;
    accent: string;
    gold: string;
    cream: string;
    muted: string;
}

export interface TerritoryZone {
    name: string;
    tag: string;
    description: string;
}

export interface RuleGroup {
    title: string;
    tag: string;
    items: string[];
}

export interface SiteContent {
    theme: ThemePalette;
    brand: {
        shortName: string;
        name: string;
        tagline: string;
        logoUrl: string;
        navJoinText: string;
    };
    hero: {
        eyebrow: string;
        titleTop: string;
        titleAccent: string;
        subtitle: string;
        primaryBtnText: string;
        primaryBtnHref: string;
        secondaryBtnText: string;
        bottomMotif: string;
        codeLabel: string;
        bgImageUrl: string;
        characterImageUrl: string;
    };
    identity: {
        eyebrow: string;
        titleLine1: string;
        titleLine2: string;
        titleAccent: string;
        paragraph1: string;
        paragraph2: string;
        stats: IdentityStat[];
    };
    story: {
        eyebrow: string;
        titlePrefix: string;
        titleAccent: string;
        subtitle: string;
        chapter1: {
            number: string;
            badge: string;
            eyebrow: string;
            titleTop: string;
            titleAccent: string;
            paragraphs: string[];
            imageUrl: string;
        };
        chapter2: {
            number: string;
            badge: string;
            eyebrow: string;
            titleTop: string;
            titleAccent: string;
            paragraphs: string[];
            imageUrl: string;
        };
        chapter3: {
            eyebrow: string;
            titleTop: string;
            titleAccent: string;
            paragraphs: string[];
            quote: string;
        };
    };
    command: {
        eyebrow: string;
        titlePrefix: string;
        titleAccent: string;
        subtitle: string;
        viewAllBtnText: string;
        footnote: string;
    };
    territory: {
        eyebrow: string;
        titleTop: string;
        titleAccent: string;
        description: string;
        badgeText: string;
        watermark: string;
        bgImageUrl: string;
        zones: TerritoryZone[];
    };
    recruitment: {
        eyebrow: string;
        titleTop: string;
        titleAccent: string;
        description: string;
        ctaText: string;
        helperText: string;
    };
    joinModal: {
        eyebrow: string;
        title: string;
        subtitle: string;
        requirementsTitle: string;
        requirements: string[];
        discordLabel: string;
        discordUrl: string;
        whatsappLabel: string;
        whatsappUrl: string;
        /** Server-only: stripped from public pages, present in the admin editor. */
        /** Server-only: edited on the integrations page, never sent to the content form. */
        discordWebhookUrl?: string;
    };
    /** Server-only, like the recruitment webhook. */
    leave?: { discordWebhookUrl: string };
    rules: {
        eyebrow: string;
        titleTop: string;
        titleAccent: string;
        subtitle: string;
        groups: RuleGroup[];
    };
    footer: {
        copyright: string;
        subtext: string;
        motto: string;
        discordLabel: string;
        discordUrl: string;
    };
    seo: {
        siteTitle: string;
        metaDescription: string;
        keywords: string;
        canonicalBaseUrl: string;
        ogTitle: string;
        ogDescription: string;
        ogSiteName: string;
        ogImageUrl: string;
        twitterCard: 'summary_large_image' | 'summary';
        robotsIndex: boolean;
    };
}

export interface SiteLayoutProps {
    theme: ThemePalette;
    brand: SiteContent['brand'];
    joinModal: SiteContent['joinModal'];
    footer: SiteContent['footer'];
    seo: SiteContent['seo'];
}

export interface SeoMetaPayload {
    title: string;
    description: string;
    keywords: string;
    robots: string;
    canonical: string;
    ogTitle: string;
    ogDescription: string;
    ogSiteName: string;
    ogUrl: string;
    ogImage: string;
    ogType: string;
    twitterCard: string;
    jsonLd: Record<string, unknown> | null;
}

export interface FlashToast {
    type: 'success' | 'error' | 'info';
    message: string;
}

export interface GalleryItem {
    id: number;
    title: string;
    image_url: string;
    category: string;
    taken_at: string | null;
    /** Admin list only; the public gallery shows visible photos alone. */
    is_visible?: boolean;
}

export interface StoryPanel {
    image_url: string;
    /** Chatlog shown in the top-left of the screenshot. */
    text: string;
    /** Chatlog shown in the bottom-left; absent on stories saved before it existed. */
    text_bottom?: string;
    /** Chat size over the screenshot in percent (80-130); 100 when absent. */
    chat_scale?: number;
}

export interface Story {
    id: number;
    title: string;
    story_date: string | null;
    participants: string;
    narrative: string;
    panels: StoryPanel[];
    /** Position counted from the first story; only sent on the public story page. */
    chapter?: number;
}

export interface StorySummary {
    id: number;
    title: string;
    story_date: string | null;
    participants: string;
    cover_url: string;
    panel_count: number;
    chapter: number;
}

export interface AnnouncementRecord {
    id: number;
    title: string;
    body: string;
    author_name: string;
    created_at: string;
}

export interface LeaveRecord {
    id: number;
    member_name: string;
    starts_on: string;
    ends_on: string;
    reason: string;
    proof_url: string | null;
    created_at: string;
}

export type RecruitmentStatus =
    | 'pending'
    | 'interview'
    | 'accepted'
    | 'rejected';

export interface RecruitmentApplication {
    id: number;
    ic_name: string;
    ooc_age: number | null;
    discord_tag: string;
    whatsapp: string;
    active_hours: string;
    rp_experience: string;
    reason: string;
    status: RecruitmentStatus;
    admin_notes: string;
    created_at: string;
}
