<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\StockItem;
use App\Models\SystemSetting;
use App\Models\TrainingProgramme;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $recentActivity = $user->hasPermission('audit.view')
            ? AuditLog::query()->with('actor')->latest('created_at')->limit(8)->get()
            : AuditLog::query()->where('actor_id', $user->id)->latest('created_at')->limit(8)->get();

        return view('admin.dashboard', [
            'stats' => [
                'active_artisans' => Artisan::query()->where('status', ArtisanStatus::Active->value)->count(),
                'training_programmes' => TrainingProgramme::query()->count(),
                'default_currency' => SystemSetting::getValue('currency.default', config('msems.default_currency', 'KES')),
                'active_users' => User::query()->where('is_active', true)->count(),
                'roles_count' => Role::query()->count(),
                'low_stock_items' => StockItem::query()->where('is_active', true)->lowStock()->count(),
            ],
            'recentActivity' => $recentActivity,
        ]);
    }
}
