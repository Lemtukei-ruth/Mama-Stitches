<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actionFilter = trim((string) $request->query('action', ''));

        $logs = AuditLog::query()
            ->with('actor')
            ->when($actionFilter !== '', fn ($query) => $query->where('action', 'like', "%{$actionFilter}%"))
            ->latest('created_at')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actionFilter' => $actionFilter,
        ]);
    }
}
