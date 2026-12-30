<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanStatus;
use App\Enums\StockLocationType;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\StockLocation;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockLocationController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $locations = StockLocation::query()
            ->with('artisan')
            ->withCount(['balances as stocked_items_count' => fn ($q) => $q->where('quantity_on_hand', '!=', 0)])
            ->orderBy('name')
            ->get();

        return view('admin.inventory.locations.index', [
            'locations' => $locations,
            'locationTypes' => StockLocationType::cases(),
            'artisans' => Artisan::query()
                ->where('status', ArtisanStatus::Active->value)
                ->orderBy('artisan_no')
                ->get(['id', 'artisan_no', 'first_name', 'last_name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:stock_locations,name'],
            'location_type' => ['required', Rule::enum(StockLocationType::class)],
            'artisan_id' => [
                'nullable',
                Rule::requiredIf($request->input('location_type') === StockLocationType::Artisan->value),
                'integer',
                'exists:artisans,id',
            ],
            'address_or_description' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['location_type'] !== StockLocationType::Artisan->value) {
            $validated['artisan_id'] = null;
        }

        $location = StockLocation::query()->create([...$validated, 'is_active' => true]);

        $this->auditService->record('stock_location.created', $location, after: [
            'name' => $location->name,
            'location_type' => $location->location_type->value,
            'artisan_id' => $location->artisan_id,
        ]);

        return redirect()
            ->route('admin.inventory.locations.index')
            ->with('status', "Stock location {$location->name} created.");
    }

    public function toggleActive(StockLocation $location): RedirectResponse
    {
        $location->update(['is_active' => ! $location->is_active]);

        $this->auditService->record(
            $location->is_active ? 'stock_location.activated' : 'stock_location.deactivated',
            $location
        );

        return redirect()
            ->route('admin.inventory.locations.index')
            ->with('status', "Location {$location->name} ".($location->is_active ? 'activated' : 'deactivated').'.');
    }
}
