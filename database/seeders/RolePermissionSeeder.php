<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Overview
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'description' => 'Access the MSEMS operational dashboard.'],

            // Artisan & Training
            ['slug' => 'artisans.view', 'name' => 'View Artisans', 'description' => 'View artisan profiles, skills and development stages.'],
            ['slug' => 'artisans.manage', 'name' => 'Manage Artisans', 'description' => 'Create and update artisan records and skills.'],
            ['slug' => 'artisans.publish', 'name' => 'Approve Public Artisan Stories', 'description' => 'Approve consented artisan stories for public display.'],
            ['slug' => 'training.view', 'name' => 'View Training', 'description' => 'View training programmes, sessions and assessments.'],
            ['slug' => 'training.manage', 'name' => 'Manage Training', 'description' => 'Create programmes, sessions, attendance and assessments.'],

            // Inventory & Production
            ['slug' => 'inventory.view', 'name' => 'View Inventory', 'description' => 'View stock items, balances and movement history.'],
            ['slug' => 'inventory.manage', 'name' => 'Manage Inventory', 'description' => 'Record receipts, issues, returns, transfers and wastage.'],
            ['slug' => 'inventory.adjust', 'name' => 'Adjust Stock Balances', 'description' => 'Record audited stock adjustments with justification.'],
            ['slug' => 'production.view', 'name' => 'View Production', 'description' => 'View production orders, assignments and inspections.'],
            ['slug' => 'production.manage', 'name' => 'Manage Production', 'description' => 'Create production orders, assign artisans and record inspections.'],

            // Catalogue & Orders
            ['slug' => 'catalogue.view', 'name' => 'View Product Catalogue', 'description' => 'View products, variants and specifications.'],
            ['slug' => 'catalogue.manage', 'name' => 'Manage Product Catalogue', 'description' => 'Create and update products and variants.'],
            ['slug' => 'catalogue.publish', 'name' => 'Publish Products', 'description' => 'Publish or unpublish products on the public website.'],
            ['slug' => 'orders.view', 'name' => 'View Orders', 'description' => 'View customer records and orders.'],
            ['slug' => 'orders.manage', 'name' => 'Manage Orders', 'description' => 'Record and fulfil customer orders.'],

            // Finance & Payments
            ['slug' => 'payments.prepare', 'name' => 'Prepare Artisan Payments', 'description' => 'Prepare artisan payment batches from accepted production.'],
            ['slug' => 'payments.approve', 'name' => 'Approve Artisan Payments', 'description' => 'Founder-only approval and release of artisan payments.'],
            ['slug' => 'finance.view', 'name' => 'View Financial Records', 'description' => 'View expenses, product costing and financial summaries.'],
            ['slug' => 'finance.manage', 'name' => 'Manage Financial Records', 'description' => 'Record and approve operating expenses and costing.'],

            // Partnerships & Funding
            ['slug' => 'partnerships.view', 'name' => 'View Partnerships & Funding', 'description' => 'View partners, opportunities, applications and funded projects.'],
            ['slug' => 'partnerships.manage', 'name' => 'Manage Partnerships & Funding', 'description' => 'Manage partner CRM, funding applications and private documents.'],
            ['slug' => 'documents.private.access', 'name' => 'Access Private Documents', 'description' => 'Download restricted funding and personal documents.'],

            // Reports & CMS
            ['slug' => 'reports.operational', 'name' => 'View Operational Reports', 'description' => 'View and export operational and field reports.'],
            ['slug' => 'reports.executive', 'name' => 'View Executive & Impact Reports', 'description' => 'View restricted financial, donor and impact reports.'],
            ['slug' => 'cms.manage', 'name' => 'Manage Website Content', 'description' => 'Draft and edit website pages, journal posts and banners.'],
            ['slug' => 'cms.publish', 'name' => 'Publish Website Content', 'description' => 'Approve and publish public website pages and stories.'],

            // Administration (Founder-only)
            ['slug' => 'users.manage', 'name' => 'Manage Users', 'description' => 'Create, edit and deactivate internal MSEMS users.'],
            ['slug' => 'roles.manage', 'name' => 'Manage Roles & Permissions', 'description' => 'Inspect and manage role-permission assignments.'],
            ['slug' => 'settings.manage', 'name' => 'Manage System Settings', 'description' => 'Configure business profile, currencies and stock rules.'],
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'description' => 'Inspect system audit trails and security events.'],
        ];

        $permissionIdsBySlug = [];
        foreach ($permissions as $item) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'description' => $item['description']]
            );
            $permissionIdsBySlug[$item['slug']] = $permission->id;
        }

        $founder = Role::query()->updateOrCreate(
            ['slug' => Role::FOUNDER],
            [
                'name' => 'Founder',
                'description' => 'Administrator with full oversight across brand, content, finance approvals, partnerships, funding, user administration and reporting.',
            ]
        );
        $founder->permissions()->sync(array_values($permissionIdsBySlug));

        $operationsManager = Role::query()->updateOrCreate(
            ['slug' => Role::OPERATIONS_MANAGER],
            [
                'name' => 'Operations Manager',
                'description' => 'Operational role managing artisans, training, materials, production, quality, stock operations, payment preparation and field reporting.',
            ]
        );

        $opsPermissionSlugs = [
            'dashboard.view',
            'artisans.view',
            'artisans.manage',
            'training.view',
            'training.manage',
            'inventory.view',
            'inventory.manage',
            'production.view',
            'production.manage',
            'catalogue.view',
            'orders.view',
            'orders.manage',
            'payments.prepare',
            'reports.operational',
        ];

        $operationsManager->permissions()->sync(
            array_map(fn (string $slug): int => $permissionIdsBySlug[$slug], $opsPermissionSlugs)
        );
    }
}
