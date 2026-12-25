<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $hex = ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{3,8}$/'];

        return [
            'theme' => ['sometimes', 'array'],
            'theme.dark' => $hex,
            'theme.surface' => $hex,
            'theme.surface2' => $hex,
            'theme.accent' => $hex,
            'theme.gold' => $hex,
            'theme.cream' => $hex,
            'theme.muted' => $hex,

            'brand' => ['sometimes', 'array'],
            'brand.shortName' => ['sometimes', 'required', 'string', 'max:32'],
            'brand.name' => ['sometimes', 'required', 'string', 'max:120'],
            'brand.tagline' => ['sometimes', 'nullable', 'string', 'max:120'],
            'brand.logoUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'brand.navJoinText' => ['sometimes', 'required', 'string', 'max:80'],

            'hero' => ['sometimes', 'array'],
            'hero.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'hero.titleTop' => ['sometimes', 'required', 'string', 'max:80'],
            'hero.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'hero.subtitle' => ['sometimes', 'nullable', 'string', 'max:500'],
            'hero.primaryBtnText' => ['sometimes', 'required', 'string', 'max:80'],
            'hero.primaryBtnHref' => ['sometimes', 'required', 'string', 'max:255'],
            'hero.secondaryBtnText' => ['sometimes', 'required', 'string', 'max:80'],
            'hero.bottomMotif' => ['sometimes', 'nullable', 'string', 'max:120'],
            'hero.codeLabel' => ['sometimes', 'nullable', 'string', 'max:80'],
            'hero.bgImageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'hero.characterImageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],

            'identity' => ['sometimes', 'array'],
            'identity.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'identity.titleLine1' => ['sometimes', 'required', 'string', 'max:80'],
            'identity.titleLine2' => ['sometimes', 'required', 'string', 'max:80'],
            'identity.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'identity.paragraph1' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'identity.paragraph2' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'identity.stats' => ['sometimes', 'array', 'max:8'],
            'identity.stats.*.label' => ['required_with:identity.stats', 'string', 'max:60'],
            'identity.stats.*.value' => ['required_with:identity.stats', 'string', 'max:80'],
            'identity.stats.*.accent' => ['required_with:identity.stats', 'boolean'],

            'story' => ['sometimes', 'array'],
            'story.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'story.titlePrefix' => ['sometimes', 'required', 'string', 'max:80'],
            'story.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'story.subtitle' => ['sometimes', 'nullable', 'string', 'max:500'],
            'story.chapter1' => ['sometimes', 'array'],
            'story.chapter1.badge' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter1.eyebrow' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter1.titleTop' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter1.titleAccent' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter1.paragraphs' => ['sometimes', 'array', 'max:10'],
            'story.chapter1.paragraphs.*' => ['string', 'max:2000'],
            'story.chapter1.imageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'story.chapter2' => ['sometimes', 'array'],
            'story.chapter2.badge' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter2.eyebrow' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter2.titleTop' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter2.titleAccent' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter2.paragraphs' => ['sometimes', 'array', 'max:10'],
            'story.chapter2.paragraphs.*' => ['string', 'max:2000'],
            'story.chapter2.imageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'story.chapter3' => ['sometimes', 'array'],
            'story.chapter3.eyebrow' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter3.titleTop' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter3.titleAccent' => ['sometimes', 'nullable', 'string', 'max:80'],
            'story.chapter3.paragraphs' => ['sometimes', 'array', 'max:10'],
            'story.chapter3.paragraphs.*' => ['string', 'max:2000'],
            'story.chapter3.quote' => ['sometimes', 'nullable', 'string', 'max:500'],

            'command' => ['sometimes', 'array'],
            'command.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'command.titlePrefix' => ['sometimes', 'required', 'string', 'max:80'],
            'command.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'command.subtitle' => ['sometimes', 'nullable', 'string', 'max:500'],
            'command.viewAllBtnText' => ['sometimes', 'required', 'string', 'max:80'],
            'command.footnote' => ['sometimes', 'nullable', 'string', 'max:300'],

            'territory' => ['sometimes', 'array'],
            'territory.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'territory.titleTop' => ['sometimes', 'required', 'string', 'max:80'],
            'territory.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'territory.description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'territory.badgeText' => ['sometimes', 'nullable', 'string', 'max:120'],
            'territory.watermark' => ['sometimes', 'nullable', 'string', 'max:20'],
            'territory.bgImageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'territory.zones' => ['sometimes', 'array', 'max:12'],
            'territory.zones.*.name' => ['required', 'string', 'max:120'],
            'territory.zones.*.tag' => ['nullable', 'string', 'max:80'],
            'territory.zones.*.description' => ['nullable', 'string', 'max:500'],

            'recruitment' => ['sometimes', 'array'],
            'recruitment.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'recruitment.titleTop' => ['sometimes', 'required', 'string', 'max:80'],
            'recruitment.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'recruitment.description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'recruitment.ctaText' => ['sometimes', 'required', 'string', 'max:80'],
            'recruitment.helperText' => ['sometimes', 'nullable', 'string', 'max:160'],

            'joinModal' => ['sometimes', 'array'],
            'joinModal.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'joinModal.title' => ['sometimes', 'required', 'string', 'max:120'],
            'joinModal.subtitle' => ['sometimes', 'nullable', 'string', 'max:500'],
            'joinModal.requirementsTitle' => ['sometimes', 'nullable', 'string', 'max:120'],
            'joinModal.requirements' => ['sometimes', 'array', 'max:30'],
            'joinModal.requirements.*' => ['string', 'max:255'],
            'joinModal.discordLabel' => ['sometimes', 'required', 'string', 'max:80'],
            'joinModal.discordUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'joinModal.whatsappLabel' => ['sometimes', 'required', 'string', 'max:80'],
            'joinModal.whatsappUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'joinModal.discordWebhookUrl' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:#^https://(?:(?:canary|ptb)\.)?discord(?:app)?\.com/api/webhooks/\d+/[\w-]+$#'],

            'leave' => ['sometimes', 'array'],
            'leave.discordWebhookUrl' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:#^https://(?:(?:canary|ptb)\.)?discord(?:app)?\.com/api/webhooks/\d+/[\w-]+$#'],

            'whatsapp' => ['sometimes', 'array'],
            'whatsapp.baseUrl' => ['sometimes', 'nullable', 'url:https', 'max:255'],
            'whatsapp.username' => ['sometimes', 'nullable', 'string', 'max:120'],
            // Blank keeps the saved password; the page never receives it back.
            'whatsapp.password' => ['sometimes', 'nullable', 'string', 'max:255'],
            'whatsapp.deviceId' => ['sometimes', 'nullable', 'string', 'max:120'],
            'whatsapp.communityId' => ['sometimes', 'nullable', 'string', 'regex:/^[\d-]+@g\.us$/'],
            'whatsapp.groupId' => ['sometimes', 'nullable', 'string', 'regex:/^[\d-]+@g\.us$/'],

            'rules' => ['sometimes', 'array'],
            'rules.eyebrow' => ['sometimes', 'nullable', 'string', 'max:160'],
            'rules.titleTop' => ['sometimes', 'required', 'string', 'max:80'],
            'rules.titleAccent' => ['sometimes', 'required', 'string', 'max:80'],
            'rules.subtitle' => ['sometimes', 'nullable', 'string', 'max:500'],
            'rules.groups' => ['sometimes', 'array', 'max:12'],
            'rules.groups.*.title' => ['required', 'string', 'max:120'],
            'rules.groups.*.tag' => ['nullable', 'string', 'max:60'],
            'rules.groups.*.items' => ['present', 'array', 'max:40'],
            'rules.groups.*.items.*' => ['string', 'max:500'],

            'footer' => ['sometimes', 'array'],
            'footer.copyright' => ['sometimes', 'nullable', 'string', 'max:160'],
            'footer.subtext' => ['sometimes', 'nullable', 'string', 'max:160'],
            'footer.motto' => ['sometimes', 'nullable', 'string', 'max:160'],
            'footer.discordLabel' => ['sometimes', 'nullable', 'string', 'max:80'],
            'footer.discordUrl' => ['sometimes', 'nullable', 'string', 'max:500'],

            'seo' => ['sometimes', 'array'],
            'seo.siteTitle' => ['sometimes', 'nullable', 'string', 'max:160'],
            'seo.metaDescription' => ['sometimes', 'nullable', 'string', 'max:500'],
            'seo.keywords' => ['sometimes', 'nullable', 'string', 'max:500'],
            'seo.canonicalBaseUrl' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo.ogTitle' => ['sometimes', 'nullable', 'string', 'max:160'],
            'seo.ogDescription' => ['sometimes', 'nullable', 'string', 'max:500'],
            'seo.ogSiteName' => ['sometimes', 'nullable', 'string', 'max:120'],
            'seo.ogImageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
            'seo.twitterCard' => ['sometimes', 'in:summary_large_image,summary'],
            'seo.robotsIndex' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme.*.regex' => 'Warna tema harus berupa kode hex, misalnya #DA4E4E.',
            'joinModal.discordWebhookUrl.regex' => 'URL webhook harus berupa https://discord.com/api/webhooks/...',
            'leave.discordWebhookUrl.regex' => 'URL webhook harus berupa https://discord.com/api/webhooks/...',
            'whatsapp.baseUrl.url' => 'URL GoWA harus berupa https://...',
            'whatsapp.communityId.regex' => 'ID grup pengumuman komunitas harus berupa 1203...@g.us.',
            'whatsapp.groupId.regex' => 'ID grup harus berupa 1203...@g.us.',
            'territory.zones.*.name.required' => 'Nama zona wajib diisi.',
            'rules.groups.*.title.required' => 'Judul grup rules wajib diisi.',
        ];
    }

    /**
     * Normalize null string fields to empty string to keep JSON payload shape uniform.
     *
     * @return array<string, mixed>
     */
    public function normalizedContent(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();
        if (array_key_exists('password', $data['whatsapp'] ?? []) && blank($data['whatsapp']['password'])) {
            unset($data['whatsapp']['password']);
        }

        return $this->nullsToEmptyStrings($data);
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return array<array-key, mixed>
     */
    private function nullsToEmptyStrings(array $items): array
    {
        foreach ($items as $key => $value) {
            if (is_array($value)) {
                $items[$key] = $this->nullsToEmptyStrings($value);
            } elseif ($value === null) {
                $items[$key] = '';
            }
        }

        return $items;
    }
}
