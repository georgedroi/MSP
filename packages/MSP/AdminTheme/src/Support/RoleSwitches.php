<?php

namespace MSP\AdminTheme\Support;

/**
 * The twelve plain-language switches on the studio roles page, each standing for a group of permission keys. The
 * groups are chosen so the seeded staff roles map onto them exactly: Orders & packing is the first four, Manager the
 * first seven. Keys a role holds outside every group are kept as they are when the role is saved.
 */
class RoleSwitches
{
    /**
     * Switch name and the permission keys it grants, parents included.
     */
    public const GROUPS = [
        'orders' => [
            'dashboard', 'sales', 'sales.orders', 'sales.orders.view', 'sales.transactions', 'sales.transactions.view',
            'sales.invoices', 'sales.invoices.view', 'sales.invoices.create', 'sales.refunds', 'sales.refunds.view',
            'sales.workspace', 'sales.orders.workflow', 'sales.tng_payments',
        ],
        'shipping' => ['sales', 'sales.shipments', 'sales.shipments.view', 'sales.shipments.create', 'sales.to_ship'],
        'returns' => ['sales', 'sales.rma', 'sales.rma.requests', 'sales.rma.workspace'],
        'sales-figures' => ['reporting', 'reporting.sales'],
        'order-changes' => ['sales', 'sales.orders', 'sales.orders.create', 'sales.orders.cancel'],
        'refunds' => ['sales', 'sales.refunds', 'sales.refunds.view', 'sales.refunds.create'],
        'promotions' => [
            'marketing', 'marketing.promotions', 'marketing.promotions.workspace',
            'marketing.promotions.cart_rules', 'marketing.promotions.cart_rules.create', 'marketing.promotions.cart_rules.copy',
            'marketing.promotions.cart_rules.edit', 'marketing.promotions.cart_rules.delete',
            'marketing.promotions.catalog_rules', 'marketing.promotions.catalog_rules.create',
            'marketing.promotions.catalog_rules.edit', 'marketing.promotions.catalog_rules.delete',
        ],
        'finance' => [
            'sales', 'sales.invoices', 'sales.invoices.view', 'sales.invoices.workspace', 'sales.refunds',
            'sales.refunds.view', 'sales.refunds.workspace', 'reporting', 'reporting.customers', 'reporting.products',
        ],
        'products' => [
            'catalog', 'catalog.products', 'catalog.products.create', 'catalog.products.copy', 'catalog.products.edit',
            'catalog.products.workspace', 'catalog.product_entry', 'catalog.product_tags', 'catalog.product_pricing',
            'catalog.product_stock', 'catalog.media_bank',
        ],
        'customers' => [
            'customers', 'customers.customers', 'customers.customers.edit', 'customers.customers.workspace',
            'customers.addresses', 'customers.addresses.create', 'customers.addresses.edit', 'customers.note',
            'customers.reviews', 'customers.reviews.edit', 'customers.reviews.workspace',
        ],
        'store' => [
            'configuration', 'settings', 'settings.workspace', 'appearance', 'appearance.themes',
            'appearance.sections', 'appearance.sections.create', 'appearance.sections.edit', 'appearance.sections.delete',
            'cms', 'cms.create', 'cms.edit', 'catalog', 'catalog.categories', 'catalog.categories.create',
            'catalog.categories.edit', 'catalog.categories.menu',
        ],
        'team' => [
            'settings', 'settings.users', 'settings.users.create', 'settings.users.edit', 'settings.users.delete',
            'settings.roles', 'settings.roles.create', 'settings.roles.edit', 'settings.roles.delete',
        ],
    ];

    /**
     * Each switch for a role's keys: its keys, whether the role holds all of them (on) or only some (partly), and
     * the keys it holds from the group.
     *
     * @return array<string, array{keys: array<int, string>, on: bool, partly: bool, held: array<int, string>}>
     */
    public static function forPermissions(array $permissions): array
    {
        $on = collect(self::GROUPS)->filter(fn (array $keys) => ! array_diff($keys, $permissions));
        $covered = $on->flatten()->unique()->all();

        return collect(self::GROUPS)->map(function (array $keys, string $group) use ($permissions, $on, $covered) {
            $held = $on->has($group) ? $keys : array_values(array_diff(array_intersect($keys, $permissions), $covered));

            return [
                'keys' => $keys,
                'on' => $on->has($group),
                'partly' => ! $on->has($group) && $held !== [],
                'held' => $held,
            ];
        })->all();
    }

    /**
     * Keys a role holds outside every switch, kept as they are when it is saved.
     *
     * @return array<int, string>
     */
    public static function outside(array $permissions): array
    {
        return array_values(array_diff($permissions, array_merge(...array_values(self::GROUPS))));
    }
}
