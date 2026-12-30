<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'group' => 'business',
                'key' => 'business.name',
                'value' => 'Mama Stitches',
                'type' => 'string',
                'description' => 'Public enterprise name displayed across the website and portal.',
            ],
            [
                'group' => 'business',
                'key' => 'business.tagline',
                'value' => 'Stitching skills, opportunity and independence into every story.',
                'type' => 'string',
                'description' => 'Enterprise tagline used on public pages.',
            ],
            [
                'group' => 'business',
                'key' => 'business.contact_email',
                'value' => 'hello@mamastitches.com',
                'type' => 'string',
                'description' => 'Primary contact email address.',
            ],
            [
                'group' => 'currency',
                'key' => 'currency.default',
                'value' => 'KES',
                'type' => 'string',
                'description' => 'Default operational currency (ISO 4217 three-letter code).',
            ],
            [
                'group' => 'stock',
                'key' => 'stock.reserve_on_order_confirm',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Reserve available finished-goods stock automatically when an order is confirmed.',
            ],
            [
                'group' => 'stock',
                'key' => 'stock.allow_negative_stock',
                'value' => '0',
                'type' => 'boolean',
                'description' => 'Reject stock issues or transfers exceeding available stock when disabled.',
            ],
            [
                'group' => 'orders',
                'key' => 'orders.public_mode',
                'value' => 'enquiry',
                'type' => 'string',
                'description' => 'Public ordering mode: enquiry, whatsapp, or checkout.',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
