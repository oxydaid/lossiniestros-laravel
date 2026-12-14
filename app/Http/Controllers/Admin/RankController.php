<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertLookupRequest;
use App\Models\Rank;
use App\Services\OrganizationLookupService;
use Illuminate\Http\RedirectResponse;

class RankController extends Controller
{
    public function __construct(
        private readonly OrganizationLookupService $lookups,
    ) {}

    public function store(UpsertLookupRequest $request): RedirectResponse
    {
        /** @var array{name: string, description?: ?string, hierarchy_level?: int} $data */
        $data = $request->validated();
        $created = $this->lookups->create('rank', $data);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Jabatan \"{$created->name}\" ditambahkan.",
        ]);
    }

    public function update(UpsertLookupRequest $request, Rank $rank): RedirectResponse
    {
        /** @var array{name: string, description?: ?string, hierarchy_level?: int} $data */
        $data = $request->validated();
        $updated = $this->lookups->update('rank', $rank, $data);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Jabatan \"{$updated->name}\" diperbarui.",
        ]);
    }

    public function destroy(Rank $rank): RedirectResponse
    {
        $name = $rank->name;
        $this->lookups->delete($rank);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Jabatan \"{$name}\" dihapus.",
        ]);
    }
}
