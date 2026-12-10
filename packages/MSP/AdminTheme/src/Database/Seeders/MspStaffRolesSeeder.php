<?php

namespace MSP\AdminTheme\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\User\Repositories\RoleRepository;

/**
 * Creates or updates the three MSP staff roles by name: Orders & packing, Manager and Super Admin. Safe to run again;
 * it never changes which role an admin account has, so the owner keeps their own role.
 */
class MspStaffRolesSeeder extends Seeder
{
    /**
     * Daily order work: payments to verify, packing, J&T, returns and sales figures. No finance pages, no refunds,
     * no promotions, products or customers.
     */
    public const ORDERS_AND_PACKING = [
        'dashboard',
        'reporting', 'reporting.sales',
        'sales', 'sales.orders', 'sales.orders.view',
        'sales.transactions', 'sales.transactions.view',
        'sales.invoices', 'sales.invoices.view', 'sales.invoices.create',
        'sales.shipments', 'sales.shipments.view', 'sales.shipments.create',
        'sales.refunds', 'sales.refunds.view',
        'sales.rma', 'sales.rma.requests',
        'sales.workspace', 'sales.tng_payments', 'sales.to_ship', 'sales.rma.workspace', 'sales.orders.workflow',
    ];

    /**
     * Manager extras: refunds, creating and cancelling orders (an order is changed by cancelling and placing it
     * again), vouchers and sale prices.
     */
    public const MANAGER_EXTRA = [
        'sales.refunds.create', 'sales.orders.create', 'sales.orders.cancel',
        'marketing', 'marketing.promotions', 'marketing.promotions.workspace',
        'marketing.promotions.cart_rules', 'marketing.promotions.cart_rules.create', 'marketing.promotions.cart_rules.copy',
        'marketing.promotions.cart_rules.edit', 'marketing.promotions.cart_rules.delete',
        'marketing.promotions.catalog_rules', 'marketing.promotions.catalog_rules.create',
        'marketing.promotions.catalog_rules.edit', 'marketing.promotions.catalog_rules.delete',
    ];

    /**
     * Create the repository the roles are saved through.
     */
    public function __construct(protected RoleRepository $roleRepository) {}

    /**
     * Create or update the three roles in one transaction.
     */
    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::roles() as $role) {
                $existing = $this->roleRepository->findOneByField('name', $role['name']);

                $existing
                    ? $this->roleRepository->update($role, $existing->id)
                    : $this->roleRepository->create($role);
            }
        });
    }

    /**
     * The three roles as saved: name, description, permission type and keys.
     *
     * @return array<int, array{name: string, description: string, permission_type: string, permissions: array<int, string>}>
     */
    public static function roles(): array
    {
        return [
            [
                'name' => 'Orders & packing',
                'description' => 'Daily orders: verify payments, pack, J&T, returns and sales figures',
                'permission_type' => 'custom',
                'permissions' => self::ORDERS_AND_PACKING,
            ],
            [
                'name' => 'Manager',
                'description' => 'Orders and packing, plus refunds, create and cancel orders, vouchers and sale prices',
                'permission_type' => 'custom',
                'permissions' => array_values(array_unique(array_merge(self::ORDERS_AND_PACKING, self::MANAGER_EXTRA))),
            ],
            [
                'name' => 'Super Admin',
                'description' => 'Everything',
                'permission_type' => 'all',
                'permissions' => [],
            ],
        ];
    }
}
