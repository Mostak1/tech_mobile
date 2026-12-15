<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BusinessRolesSeeder extends Seeder
{
    /**
     * Seed standard business roles (Salesman, Cashier, Manager) idempotently.
     * Safe to run on both existing tenant databases and newly provisioned businesses.
     */
    public function run(): void
    {
        $definitions = $this->roleDefinitions();

        foreach ($definitions as $def) {
            $roleId = $this->upsertRole($def['name'], $def['label'], $def['description']);
            $permissionIds = $this->resolvePermissionIds($def['permissions']);
            $this->syncRolePermissions($roleId, $permissionIds);
        }
    }

    /**
     * Role definitions with exact permission rules.
     */
    public function roleDefinitions(): array
    {
        $allPermissions = DB::table('permissions')->pluck('name')->all();

        $salesmanPermissions = [
            'dashboard',
            'Pos_view',
            'Sales_view',
            'Sales_add',
            'Sales_edit',
            'payment_sales_view',
            'payment_sales_add',
            'payment_sales_edit',
            'Sale_Returns_view',
            'Sale_Returns_add',
            'Sale_Returns_edit',
            'Quotations_view',
            'Quotations_add',
            'Quotations_edit',
            'shipment',
            'real_time_sales_counter',
            'draft_invoices_report',
            'pay_due',
            // Products: only products_delete is allowed; no other *_delete permissions
            'products_view',
            'products_add',
            'products_edit',
            'products_delete',
            'barcode_view',
            'category',
            'subcategory',
            'brand',
            'unit',
            'stock_report',
            'Warehouse_report',
            'Customers_view',
            'Customers_add',
            'Customers_edit',
            // View-only store orders (no e-commerce delete / CMS manage)
            'Orders_view',
        ];

        // Enforce rule: Salesman cannot delete anything except products
        $salesmanPermissions = array_values(array_filter(
            $salesmanPermissions,
            fn (string $perm) => $perm === 'products_delete' || ! str_contains(strtolower($perm), 'delete')
        ));

        $cashierPermissions = [
            'dashboard',
            'Pos_view',
            'real_time_sales_counter',
            'customer_display_screen_setup',
            'Sales_view',
            'Sales_add',
            'Sales_edit',
            'Sale_Returns_view',
            'Sale_Returns_add',
            'Quotations_view',
            'Quotations_add',
            'pay_due',
            'pay_sale_return_due',
            'draft_invoices_report',
            'discount_summary_report',
            'tax_summary_report',
            // Cashier accounting / hisab
            'payment_sales_view',
            'payment_sales_add',
            'payment_sales_edit',
            'payment_returns_view',
            'payment_returns_add',
            'payment_methods',
            'account',
            'deposit_view',
            'deposit_add',
            'deposit_edit',
            'expense_view',
            'expense_add',
            'expense_edit',
            'transfer_money',
            'cash_register_report',
            'cash_flow_report',
            'report_transactions',
            'expenses_report',
            'deposits_report',
            'Reports_payments_Sales',
            'Reports_payments_Sale_Returns',
            'Reports_sales',
            // Catalog & customers
            'products_view',
            'barcode_view',
            'Customers_view',
            'Customers_add',
            'Customers_edit',
            'Orders_view',
        ];

        $managerExcluded = [
            'users_view',
            'users_add',
            'users_edit',
            'users_delete',
            'permissions_view',
            'permissions_add',
            'permissions_edit',
            'permissions_delete',
            'setting_system',
            'backup',
            'module_settings',
            'update_settings',
            'appearance_settings',
            'translations_settings',
            'mail_settings',
            'sms_settings',
            'payment_gateway',
            'pos_settings',
            'woocommerce_settings',
            'quickbooks_settings',
            'login_device_management',
            'report_device_management',
            'report_error_logs',
            'system_health_view',
            'webhooks_view',
            'webhooks_add',
            'webhooks_edit',
            'webhooks_delete',
            'subscription_product',
        ];

        $managerPermissions = array_values(array_diff($allPermissions, $managerExcluded));

        $ecommerceManagerPermissions = [
            'dashboard',
            'Store_settings_view',
            'Orders_view',
            'Collections_view',
            'Banners_view',
            'Subscribers_view',
            'Messages_view',
            'ecommerce_cms_manage',
            'products_view',
            'products_add',
            'products_edit',
            'products_delete',
            'barcode_view',
            'product_import',
            'opening_stock_import',
            'count_stock',
            'Reports_quantity_alerts',
            'category',
            'subcategory',
            'brand',
            'unit',
            'warehouse',
            'stock_report',
            'Warehouse_report',
            'Customers_view',
            'Customers_add',
            'Customers_edit',
            'shipment',
        ];

        return [
            [
                'name' => 'Salesman',
                'label' => 'Salesman',
                'description' => 'POS & Sales access; cannot delete POS, E-commerce, or other records except products.',
                'permissions' => $salesmanPermissions,
            ],
            [
                'name' => 'Cashier',
                'label' => 'Cashier',
                'description' => 'Cashier billing, POS, payments, cash register, expenses, deposits, and hisab reports.',
                'permissions' => $cashierPermissions,
            ],
            [
                'name' => 'Manager',
                'label' => 'Manager',
                'description' => 'Full POS, Inventory, E-commerce, and operational data access without system/user administration.',
                'permissions' => $managerPermissions,
            ],
            [
                'name' => 'Ecommerce Manager',
                'label' => 'Ecommerce Manager',
                'description' => 'Dedicated E-commerce Storefront, Orders, CMS, Catalog, and Online Customers access without POS or system administration.',
                'permissions' => $ecommerceManagerPermissions,
            ],
        ];
    }

    protected function upsertRole(string $name, string $label, string $description): int
    {
        $existingId = DB::table('roles')
            ->where('name', $name)
            ->whereNull('deleted_at')
            ->value('id');

        if ($existingId) {
            DB::table('roles')->where('id', $existingId)->update([
                'label' => $label,
                'status' => 1,
                'description' => $description,
                'updated_at' => now(),
            ]);

            return (int) $existingId;
        }

        return (int) DB::table('roles')->insertGetId([
            'name' => $name,
            'label' => $label,
            'status' => 1,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function resolvePermissionIds(array $permissionNames): array
    {
        if (empty($permissionNames)) {
            return [];
        }

        return DB::table('permissions')
            ->whereIn('name', $permissionNames)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function syncRolePermissions(int $roleId, array $permissionIds): void
    {
        DB::table('permission_role')->where('role_id', $roleId)->delete();

        if (empty($permissionIds)) {
            return;
        }

        $rows = array_map(fn (int $permId) => [
            'permission_id' => $permId,
            'role_id' => $roleId,
        ], array_values(array_unique($permissionIds)));

        DB::table('permission_role')->insert($rows);
    }
}
