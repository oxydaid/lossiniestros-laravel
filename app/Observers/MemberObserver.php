<?php

namespace App\Observers;

use App\Models\Member;
use App\Models\User;
use App\Services\MediaStorageService;
use App\Services\OrganizationLookupService;
use App\Services\SiteContentService;

class MemberObserver
{
    public function __construct(
        private readonly MediaStorageService $media,
        private readonly SiteContentService $siteContent,
        private readonly OrganizationLookupService $lookups,
    ) {}

    /**
     * Runs after the row is written, so the old avatar is only removed once nothing uses it.
     */
    public function updated(Member $member): void
    {
        if ($member->wasChanged('avatar_url')) {
            /** @var string|null $previousUrl */
            $previousUrl = $member->getOriginal('avatar_url');
            $this->media->deleteUnusedImage($previousUrl);
        }
    }

    public function saved(Member $member): void
    {
        $this->siteContent->forgetHighCommandCache();
        $this->lookups->forgetMemberDivisionsCache();
    }

    public function deleted(Member $member): void
    {
        User::query()->where('member_id', $member->id)->delete();
        $this->media->deleteUnusedImage($member->avatar_url);
        $this->siteContent->forgetHighCommandCache();
        $this->lookups->forgetMemberDivisionsCache();
    }
}
