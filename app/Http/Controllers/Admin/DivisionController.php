<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertLookupRequest;
use App\Models\Division;
use App\Services\OrganizationLookupService;
use Illuminate\Http\RedirectResponse;

class DivisionController extends Controller
{
    public function __construct(
        private readonly OrganizationLookupService $lookups,
    ) {}

    public function store(UpsertLookupRequest $request): RedirectResponse
    {
        /** @var array{name: string, description?: ?string, display_order?: int} $data */
        $data = $request->validated();
        $created = $this->lookups->create('division', $data);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Divisi \"{$created->name}\" ditambahkan.",
        ]);
    }

    public function update(UpsertLookupRequest $request, Division $division): RedirectResponse
    {
        /** @var array{name: string, description?: ?string, display_order?: int} $data */
        $data = $request->validated();
        $updated = $this->lookups->update('division', $division, $data);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Divisi \"{$updated->name}\" diperbarui.",
        ]);
    }

    public function destroy(Division $division): RedirectResponse
    {
        $name = $division->name;
        $this->lookups->delete($division);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Divisi \"{$name}\" dihapus.",
        ]);
    }
}
