<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactEnquiryController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $enquiries = ContactEnquiry::query()->latest('created_at')->paginate(20);

        return view('admin.cms.enquiries.index', compact('enquiries'));
    }

    public function updateStatus(Request $request, ContactEnquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,in_progress,closed'],
        ]);

        $before = $enquiry->status;
        $enquiry->update(['status' => $data['status']]);

        $this->auditService->record('cms.enquiry_updated', $enquiry, before: ['status' => $before], after: ['status' => $enquiry->status]);

        return redirect()
            ->route('admin.cms.enquiries.index')
            ->with('status', 'Enquiry status updated.');
    }
}
