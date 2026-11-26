<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Carrier::class);

        return view('carriers.index', [
            'carriers' => Carrier::withCount('shipments')->orderBy('name')->paginate(12),
        ]);
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        Gate::authorize('create', Carrier::class);

        $carrier = Carrier::create($request->validated());

        $this->auditLogService->log($request->user(), 'CARRIER_CREATED', 'Carrier', $carrier->id, "Created carrier {$carrier->name} ({$carrier->code}).");

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} added.");
    }

    public function edit(Carrier $carrier): View
    {
        Gate::authorize('update', $carrier);

        return view('carriers.edit', ['carrier' => $carrier]);
    }

    public function update(Request $request, Carrier $carrier): RedirectResponse
    {
        Gate::authorize('update', $carrier);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', Rule::unique('carriers', 'code')->ignore($carrier->id)],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);

        $carrier->update($validated);
        $this->auditLogService->log($request->user(), 'CARRIER_UPDATED', 'Carrier', $carrier->id, "Updated carrier {$carrier->name}.");

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Request $request, Carrier $carrier): RedirectResponse
    {
        Gate::authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return back()->with('error', 'Cannot delete a carrier that has assigned shipments.');
        }

        $name = $carrier->name;
        $id = $carrier->id;
        $carrier->delete();

        $this->auditLogService->log($request->user(), 'CARRIER_DELETED', 'Carrier', $id, "Deleted carrier {$name}.");

        return redirect()->route('carriers.index')->with('success', "Carrier {$name} deleted.");
    }
}
