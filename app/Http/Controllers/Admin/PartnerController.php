<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PartnerCategory;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $partners = Partner::query()
            ->withCount(['contacts', 'engagements', 'opportunities'])
            ->orderBy('name')
            ->paginate(config('msems.pagination.default', 20));

        return view('admin.partnerships.partners.index', [
            'partners' => $partners,
            'categories' => PartnerCategory::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::enum(PartnerCategory::class)],
            'website' => ['nullable', 'url', 'max:255'],
            'location' => ['nullable', 'string', 'max:190'],
            'focus_areas' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $partner = Partner::query()->create([...$data, 'status' => 'active']);
        $this->auditService->record('partner.created', $partner, after: ['name' => $partner->name]);

        return redirect()
            ->route('admin.partnerships.partners.show', $partner)
            ->with('status', "Partner \"{$partner->name}\" added.");
    }

    public function show(Partner $partner): View
    {
        $partner->load(['contacts', 'engagements.owner', 'opportunities']);

        return view('admin.partnerships.partners.show', compact('partner'));
    }

    public function storeContact(Request $request, Partner $partner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $partner->contacts()->create([
            ...$data,
            'is_primary' => $request->boolean('is_primary'),
        ]);

        return redirect()
            ->route('admin.partnerships.partners.show', $partner)
            ->with('status', 'Partner contact saved.');
    }

    public function storeEngagement(Request $request, Partner $partner): RedirectResponse
    {
        $data = $request->validate([
            'engagement_date' => ['required', 'date'],
            'channel' => ['required', 'string', 'max:60'],
            'subject' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:3000'],
            'next_action' => ['nullable', 'string', 'max:1000'],
            'follow_up_date' => ['nullable', 'date'],
        ]);

        $partner->engagements()->create([
            ...$data,
            'owner_user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.partnerships.partners.show', $partner)
            ->with('status', 'Partner engagement recorded.');
    }
}
