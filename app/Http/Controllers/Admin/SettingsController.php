<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => [
                'business_name' => SystemSetting::getValue('business.name', 'Mama Stitches'),
                'business_tagline' => SystemSetting::getValue('business.tagline', ''),
                'business_contact_email' => SystemSetting::getValue('business.contact_email', ''),
                'currency_default' => SystemSetting::getValue('currency.default', 'KES'),
                'stock_reserve_on_order_confirm' => SystemSetting::getValue('stock.reserve_on_order_confirm', true),
                'stock_allow_negative_stock' => SystemSetting::getValue('stock.allow_negative_stock', false),
                'orders_public_mode' => SystemSetting::getValue('orders.public_mode', 'enquiry'),
            ],
            'currencies' => config('msems.supported_currencies', ['KES' => 'Kenyan Shilling (KES)']),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $mapping = [
            'business.name' => $request->string('business_name')->toString(),
            'business.tagline' => $request->string('business_tagline')->toString(),
            'business.contact_email' => $request->string('business_contact_email')->toString(),
            'currency.default' => $request->string('currency_default')->toString(),
            'stock.reserve_on_order_confirm' => $request->boolean('stock_reserve_on_order_confirm'),
            'stock.allow_negative_stock' => $request->boolean('stock_allow_negative_stock'),
            'orders.public_mode' => $request->string('orders_public_mode')->toString(),
        ];

        $before = [];
        $after = [];

        foreach ($mapping as $key => $value) {
            $previous = SystemSetting::getValue($key);
            if ($previous !== $value) {
                $before[$key] = $previous;
                $after[$key] = $value;
                SystemSetting::setValue($key, $value, $request->user()->id);
            }
        }

        if ($after !== []) {
            $this->auditService->record(
                action: 'settings.updated',
                before: $before,
                after: $after
            );
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'System settings updated successfully.');
    }
}
