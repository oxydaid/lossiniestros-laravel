<?php

namespace App\Observers;

use App\Models\Division;
use App\Models\Rank;
use App\Services\OrganizationLookupService;

class LookupObserver
{
    public function __construct(
        private readonly OrganizationLookupService $lookups,
    ) {}

    public function saved(Division|Rank $model): void
    {
        $this->lookups->forgetAllCaches();
    }

    public function deleted(Division|Rank $model): void
    {
        $this->lookups->forgetAllCaches();
    }
}
