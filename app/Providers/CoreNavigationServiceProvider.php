<?php

namespace App\Providers;

use App\Extensions\MenuItem;
use App\Extensions\NavigationRegistry;
use Illuminate\Support\ServiceProvider;

class CoreNavigationServiceProvider extends ServiceProvider
{
    private const ICONS = [
        'home' => 'M3 11 12 3l9 8v10H3V11Z M9 21v-6h6v6',
        'invoices' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Z M9 8h6 M9 12h6 M9 16h3',
        'accounting' => 'M4 5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-2V5Z M8 8h6',
        'warehouse' => 'M3 21V9l9-6 9 6v12 M7 21v-6h10v6',
        'crm' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87',
        'store' => 'M4 9h16l-1-5H5L4 9Zm1 0v12h14V9 M9 21v-6h6v6',
        'reports' => 'M4 19V9m5 10V5m5 14v-7m5 7V3',
        'hr' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',
        'portal' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0',
        'management' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM19 12h2M3 12h2m7-9v2m0 14v2m6.36-2.64-1.42-1.42M7.05 7.05 5.64 5.64m12.72 0-1.42 1.42M7.05 16.95l-1.41 1.41',
        'access' => 'M15 7a4 4 0 1 0-7.9 1H3v4h3v3h3v-3h2.1A4 4 0 0 0 15 7Z',
        'system' => 'M4 7h10m4 0h2M4 17h4m4 0h8M14 4v6M8 14v6',
        'organization' => 'M4 21V5l8-3 8 3v16M8 8h2m4 0h2M8 12h2m4 0h2M8 16h2m4 0h2',
        'finance' => 'M3 21h18M4 10h16M5 10V7l7-4 7 4v3M7 10v11M12 10v11M17 10v11',
        'dashboard' => 'M4 4h7v7H4V4Z M13 4h7v7h-7V4Z M4 13h7v7H4v-7Z M13 13h7v7h-7v-7Z',
        'gauge' => 'M12 14l4-4 M4 18a8 8 0 1 1 16 0 M8 18h8',
        'cart' => 'M3 5h2l2.2 9.2A2 2 0 0 0 9.1 16h8.2l2.2-8H6.2 M9 20a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z M17 20a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z',
        'undo-left' => 'M9 14 4 9l5-5 M4 9h10a6 6 0 0 1 0 12h-5',
        'undo-right' => 'M15 14l5-5-5-5 M20 9H10a6 6 0 0 0 0 12h5',
        'ban' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z M5.6 5.6l12.8 12.8',
        'history' => 'M4 12a8 8 0 1 0 3-6.2 M4 4v4h4 M12 8v4l3 2',
        'bag-in' => 'M6 8h12l-1 12H7L6 8Z M9 8V6a3 3 0 0 1 6 0v2 M12 11v4l-1.6-1.6 M12 15l1.6-1.6',
        'wrench' => 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z',
        'refresh' => 'M20 12a8 8 0 1 1-3-6.2 M20 4v5h-5',
        'plus-circle' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z M12 8v8 M8 12h8',
        'archive' => 'M3 4h18v4H3V4Z M5 8v12h14V8 M9 12h6',
        'check-circle' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z M8 12l3 3 5-6',
        'file-plus' => 'M6 3h7l5 5v13H6V3Z M13 3v5h5 M12 12v6 M9 15h6',
        'files' => 'M8 3h8l4 4v14H8V3Z M16 3v4h4 M11 12h6 M11 16h6',
        'cheque' => 'M3 7h18v10H3V7Z M7 14h3 M14 14h3 M6 11h2',
        'box' => 'M12 3 4 7v10l8 4 8-4V7l-8-4Z M12 3v18 M4 7l8 4 8-4',
        'container' => 'M3 8h18v8H3V8Z M7 8v8 M11 8v8 M15 8v8 M19 8v8',
        'layers' => 'M12 3 3 8l9 5 9-5-9-5Z M3 13l9 5 9-5 M3 17l9 5 9-5',
        'briefcase' => 'M4 8h16v11H4V8Z M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2 M4 12h16',
        'tag' => 'M4 4h7l9 9-7 7-9-9V4Z M8 8h.01',
        'bar-chart' => 'M4 19h16 M7 19v-5 M12 19V7 M17 19v-9',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        'user-plus' => 'M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M8 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M19 8v6 M16 11h6',
        'users-group' => 'M17 21v-2a4 4 0 0 0-3-3.9 M9 3.1a4 4 0 0 1 0 7.8 M13 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M7 21v-2a4 4 0 0 1 3-3.9 M3 21v-2a4 4 0 0 1 3-3.9',
        'pie' => 'M12 3a9 9 0 1 0 9 9h-9V3Z',
        'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z M3 12h18 M12 3a14 14 0 0 1 0 18 M12 3a14 14 0 0 0 0 18',
        'clipboard-plus' => 'M9 4h6v3H9V4Z M17 5h2v16H5V5h2 M9 12h6 M12 9v6',
        'trending-up' => 'M3 17 9 11l4 4 8-8 M16 7h5v5',
        'calculator' => 'M6 3h12v18H6V3Z M9 7h6 M9 12h.01 M12 12h.01 M15 12h.01 M9 16h.01 M12 16h.01 M15 16h.01',
        'building' => 'M4 21V5l8-3 8 3v16 M8 8h2 M14 8h2 M8 12h2 M14 12h2 M8 16h2 M14 16h2',
        'scale' => 'M12 3v18 M8 21h8 M5 7h14 M5 7l-2 5a3 3 0 0 0 6 0L5 7Z M19 7l-2 5a3 3 0 0 0 6 0l-2-5Z',
        'calendar' => 'M4 6h16v14H4V6Z M8 3v4 M16 3v4 M4 11h16',
        'book' => 'M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4V4Z M20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6V4Z',
        'file-text' => 'M6 3h8l4 4v14H6V3Z M14 3v4h4 M9 12h6 M9 16h6',
        'notebook' => 'M6 3h13v18H6V3Z M3 7h3 M3 12h3 M3 17h3 M10 8h6 M10 12h6',
        'list' => 'M4 5h16v14H4V5Z M4 10h16 M9 5v14',
        'indent-list' => 'M4 6h16 M8 10h12 M8 14h12 M8 18h12 M4 10v8',
        'coins' => 'M15 21a6 6 0 1 1 0-12 6 6 0 0 1 0 12Z M6 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z M12 7v5l3 2',
        'calendar-check' => 'M4 6h16v14H4V6Z M8 3v4 M16 3v4 M4 11h16 M9 15l2 2 4-4',
        'inbox' => 'M4 13V5h16v8 M4 13v6h16v-6 M4 13h4l1.5 2h5L16 13h4',
        'wallet' => 'M4 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7Z M4 7a2 2 0 0 1 2-2h10 M16 13h2',
        'user-card' => 'M3 6h18v12H3V6Z M8 14a3 3 0 0 1 6 0 M11 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z M16 10h2 M16 14h2',
        'send' => 'M22 2 15 22l-4-9-9-4 20-7Z M22 2 11 13',
        'id-badge' => 'M8 3h8a2 2 0 0 1 2 2v16l-6-3-6 3V5a2 2 0 0 1 2-2Z M12 10a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z M9 15c.6-1.2 1.7-2 3-2s2.4.8 3 2',
        'shield-check' => 'M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Z M9 12l2 2 4-4',
        'key' => 'M15 7a4 4 0 1 0-7.9 1H3v4h3v3h3v-3h2.1A4 4 0 0 0 15 7Z',
        'sitemap' => 'M9 3h6v4H9V3Z M3 17h6v4H3v-4Z M15 17h6v4h-6v-4Z M12 7v6 M6 17v-4h12v4',
        'branch' => 'M4 21V4h10v17 M14 10h6v11 M4 21h16 M8 8h2 M8 12h2 M8 16h2 M17 14h.01 M17 18h.01',
        'percent' => 'M6 18 18 6 M8 10a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z M16 18a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z',
        'map-pin' => 'M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z M12 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        'file-signature' => 'M6 3h8l4 4v14H6V3Z M14 3v4h4 M9 12h6 M9 16h3 M14 16l1.5 2 2.5-3',
        'sun' => 'M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z M12 2v2 M12 20v2 M2 12h2 M20 12h2 M5 5l1.4 1.4 M17.6 17.6 19 19 M19 5l-1.4 1.4 M6.4 17.6 5 19',
        'sliders' => 'M4 7h6 M14 7h6 M12 4v6 M4 17h2 M10 17h10 M8 14v6',
        'scroll' => 'M6 3h12v18H6V3Z M9 8h6 M9 12h6 M9 16h3',
        'subjects' => 'M4 4h16v16H4V4Z M8 4v16 M4 9h4 M4 14h4',
        'bank' => 'M3 10 12 4l9 6 M5 10v10 M19 10v10 M3 20h18 M9 14v3 M15 14v3',
        'credit-card' => 'M3 6h18v12H3V6Z M3 10h18 M7 14h3',
        'cheque-book' => 'M4 5h16v14H4V5Z M8 9h8 M8 13h5',
        'sort' => 'M8 4v16 M8 20l-3-3 M8 20l3-3 M16 20V4 M16 4l-3 3 M16 4l3 3',
        'database' => 'M12 3c4.4 0 8 1.3 8 3s-3.6 3-8 3-8-1.3-8-3 3.6-3 8-3Z M20 6v12c0 1.7-3.6 3-8 3s-8-1.3-8-3V6 M8 12c1 .7 2.4 1 4 1s3-.3 4-1',
        'upload' => 'M12 16V4 M8 8l4-4 4 4 M4 16v4h16v-4',
        'activity' => 'M3 12h4l2 6 4-14 2 8h6',
        'gear' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1.08 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z',
        'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z M12 11v5 M12 8h.01',
    ];

    public function boot(NavigationRegistry $navigation): void
    {
        foreach ($this->definitions() as $definition) {
            $navigation->register(new MenuItem(...$definition));
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function definitions(): array
    {
        $items = [];
        $group = static function (string $id, string $label, ?string $parent, int $priority, array $permissions = [], ?string $icon = null) use (&$items): void {
            $items[] = compact('id', 'label', 'parent', 'priority', 'permissions', 'icon');
        };
        $link = static function (string $id, string $label, string $route, ?string $parent, int $priority, array $permissions = [], array $routeParameters = [], ?string $icon = null) use (&$items): void {
            $items[] = compact('id', 'label', 'route', 'parent', 'priority', 'permissions', 'routeParameters', 'icon');
        };

        // Main
        $link('core.home', 'Home', 'home', null, 100, ['home.*'], [], self::ICONS['home']);

        // Sales and invoices
        $group('core.invoices', 'Invoices', null, 200, [
            'invoices.dashboard', 'invoices.index', 'invoices.inactive', 'customers.create',
            'ancillary-costs.index', 'invoices.moadian-histories.index',
        ], self::ICONS['invoices']);
        $link('core.invoices.dashboard', 'Invoice Dashboard', 'invoices.dashboard', 'core.invoices', 100, ['invoices.dashboard'], [], self::ICONS['dashboard']);
        $group('core.invoices.sales', 'Sales', 'core.invoices', 200, ['invoices.index', 'invoices.moadian-histories.index'], self::ICONS['cart']);
        $link('core.invoices.sales.sell', 'Sell List', 'invoices.index', 'core.invoices.sales', 100, ['invoices.index'], ['invoice_type' => 'sell'], self::ICONS['cart']);
        $link('core.invoices.sales.return-sell', 'Return Sell List', 'invoices.index', 'core.invoices.sales', 200, ['invoices.index'], ['invoice_type' => 'return_sell'], self::ICONS['undo-left']);
        $link('core.invoices.sales.voided-sell', 'Voided Sell', 'invoices.index', 'core.invoices.sales', 300, ['invoices.index'], ['invoice_type' => 'void'], self::ICONS['ban']);
        $link('core.invoices.sales.moadian-histories', 'Moadian Histories', 'invoices.moadian-histories.index', 'core.invoices.sales', 400, ['invoices.moadian-histories.index'], [], self::ICONS['history']);
        $group('core.invoices.purchases', 'Purchases', 'core.invoices', 300, ['invoices.index', 'ancillary-costs.index'], self::ICONS['bag-in']);
        $link('core.invoices.purchases.buy', 'Buy List', 'invoices.index', 'core.invoices.purchases', 100, ['invoices.index'], ['invoice_type' => 'buy'], self::ICONS['bag-in']);
        $link('core.invoices.purchases.buy-service', 'Buy Service', 'invoices.index', 'core.invoices.purchases', 200, ['invoices.index'], ['invoice_type' => 'buy', 'service_buy' => '1'], self::ICONS['wrench']);
        $link('core.invoices.purchases.return-buy', 'Return Buy List', 'invoices.index', 'core.invoices.purchases', 300, ['invoices.index'], ['invoice_type' => 'return_buy'], self::ICONS['undo-right']);
        $link('core.invoices.purchases.service-buy-return', 'Service Buy Return', 'invoices.index', 'core.invoices.purchases', 400, ['invoices.index'], ['invoice_type' => 'return_buy', 'service_buy' => '1'], self::ICONS['refresh']);
        $link('core.invoices.purchases.ancillary-costs', 'Ancillary Cost List', 'ancillary-costs.index', 'core.invoices.purchases', 500, ['ancillary-costs.index'], [], self::ICONS['plus-circle']);
        $link('core.invoices.beginning-inventory', 'Beginning Inventory', 'invoices.index', 'core.invoices', 400, ['invoices.index'], ['invoice_type' => 'beginning_inventory'], self::ICONS['archive']);
        $link('core.invoices.inactive', 'Activate Confirmed Invoices', 'invoices.inactive', 'core.invoices', 500, ['invoices.inactive'], [], self::ICONS['check-circle']);

        // Accounting
        $group('core.accounting', 'Accounting', null, 300, ['documents.index', 'documents.create', 'cheques.index'], self::ICONS['accounting']);
        $link('core.accounting.create-document', 'Create Document', 'documents.create', 'core.accounting', 100, ['documents.create'], [], self::ICONS['file-plus']);
        $link('core.accounting.documents', 'Document List', 'documents.index', 'core.accounting', 200, ['documents.index'], [], self::ICONS['files']);
        $link('core.accounting.cheques', 'Cheque Management', 'cheques.index', 'core.accounting', 300, ['cheques.index'], [], self::ICONS['cheque']);

        // Operations
        $group('core.warehouse', 'Warehouse', null, 400, ['warehouse.dashboard', 'warehouses.index', 'products.index', 'product-groups.index', 'services.index', 'service-groups.index'], self::ICONS['warehouse']);
        foreach ([
            ['products', 'Products', 'products.index', 'box'],
            ['warehouses', 'Warehouses', 'warehouses.index', 'container'],
            ['product-groups', 'Product Groups', 'product-groups.index', 'layers'],
            ['services', 'Services', 'services.index', 'briefcase'],
            ['service-groups', 'Service Groups', 'service-groups.index', 'tag'],
            ['dashboard', 'Warehouse Dashboard', 'warehouse.dashboard', 'bar-chart'],
        ] as $index => [$id, $label, $route, $icon]) {
            $link("core.warehouse.$id", $label, $route, 'core.warehouse', ($index + 1) * 100, [$route], [], self::ICONS[$icon]);
        }

        $group('core.crm', 'CRM', null, 500, ['crm.dashboard', 'customers.index', 'customer-groups.index', 'customers.create'], self::ICONS['crm']);
        $link('core.crm.customers', 'Customers', 'customers.index', 'core.crm', 100, ['customers.index'], [], self::ICONS['users']);
        $link('core.invoices.add-customer', 'Add Customer', 'customers.create', 'core.crm', 150, ['customers.create'], [], self::ICONS['user-plus']);
        $link('core.crm.customer-groups', 'Customer Groups', 'customer-groups.index', 'core.crm', 200, ['customer-groups.index'], [], self::ICONS['users-group']);
        $link('core.crm.dashboard', 'CRM Dashboard', 'crm.dashboard', 'core.crm', 300, ['crm.dashboard'], [], self::ICONS['pie']);

        $group('core.store', 'Store', null, 600, ['invoices.create', 'store-sync.index'], self::ICONS['store']);
        $link('core.store.orders', 'Site orders', 'website-orders.index', 'core.store', 100, ['store-sync.index'], [], self::ICONS['globe']);
        $link('core.store.sync', 'Store sync', 'store-sync.index', 'core.store', 150, ['store-sync.index'], [], self::ICONS['refresh']);
        $link('core.store.manual-order', 'Register manual order', 'invoices.create', 'core.store', 200, ['invoices.create'], ['invoice_type' => 'sell'], self::ICONS['clipboard-plus']);

        $group('core.investment', 'Investment', null, 650, ['investors.index', 'profit-settlements.index'], self::ICONS['trending-up']);
        $link('core.investment.investors', 'Investors', 'investors.index', 'core.investment', 100, ['investors.index'], [], self::ICONS['trending-up']);
        $link('core.investment.settlements', 'Weekly profit settlements', 'profit-settlements.index', 'core.investment', 200, ['profit-settlements.index'], [], self::ICONS['calculator']);

        $group('core.reports', 'Reports', null, 700, [
            'reports.documents', 'reports.journal', 'reports.ledger', 'reports.sub-ledger', 'reports.trial-balance',
            'reports.inventory-turnover', 'commercial-ledgers.index', 'reports.cost-income', 'budgets.index', 'reports.company-overview',
        ], self::ICONS['reports']);
        $link('core.reports.company-overview', 'Company overview', 'reports.company-overview', 'core.reports', 100, ['reports.company-overview'], [], self::ICONS['building']);
        $link('core.reports.cost-income', 'Cost and Income Dashboard', 'reports.cost-income', 'core.reports', 200, ['reports.cost-income'], [], self::ICONS['coins']);
        $link('core.reports.monthly-workbench', 'Monthly Income and Expense Workbench', 'budgets.index', 'core.reports', 300, ['budgets.index'], [], self::ICONS['calendar']);
        $link('core.reports.commercial-ledgers', 'Commercial Ledgers', 'commercial-ledgers.index', 'core.reports', 400, ['commercial-ledgers.index'], [], self::ICONS['book']);
        $group('core.reports.accounting', 'Accounting', 'core.reports', 500, [
            'reports.documents', 'reports.journal', 'reports.ledger', 'reports.sub-ledger', 'reports.trial-balance', 'reports.inventory-turnover',
        ], self::ICONS['book']);
        foreach ([
            ['documents', 'Documents Report', 'reports.documents', 'file-text'],
            ['journal', 'Journal', 'reports.journal', 'notebook'],
            ['ledger', 'Ledger', 'reports.ledger', 'list'],
            ['sub-ledger', 'Sub Ledger', 'reports.sub-ledger', 'indent-list'],
            ['trial-balance', 'Trial Balance', 'reports.trial-balance', 'scale'],
            ['inventory-turnover', 'Inventory Turnover', 'reports.inventory-turnover', 'refresh'],
        ] as $index => [$id, $label, $route, $icon]) {
            $link("core.reports.accounting.$id", $label, $route, 'core.reports.accounting', ($index + 1) * 100, [$route], [], self::ICONS[$icon]);
        }

        $group('core.hr', 'HR', null, 800, ['salary.payrolls.dashboard', 'salary.payrolls.index', 'hr.employees.index', 'hr.personnel-requests.index', 'attendance.attendance-logs.index', 'attendance.monthly-attendances.index'], self::ICONS['hr']);
        foreach ([
            ['employees', 'Employees', 'hr.employees.index', 'id-badge'],
            ['payrolls', 'Payrolls', 'salary.payrolls.index', 'wallet'],
            ['personnel-requests', 'Personnel Requests', 'hr.personnel-requests.index', 'inbox'],
            ['attendance-logs', 'Attendance Logs', 'attendance.attendance-logs.index', 'clock'],
            ['monthly-attendances', 'Monthly Attendances', 'attendance.monthly-attendances.index', 'calendar-check'],
            ['payroll-dashboard', 'Payroll Dashboard', 'salary.payrolls.dashboard', 'wallet'],
        ] as $index => [$id, $label, $route, $icon]) {
            $link("core.hr.$id", $label, $route, 'core.hr', ($index + 1) * 100, [$route], [], self::ICONS[$icon]);
        }

        $group('core.portal', 'My Portal', null, 900, ['employee-portal.dashboard'], self::ICONS['portal']);
        foreach ([
            ['dashboard', 'Dashboard', 'employee-portal.dashboard', 'gauge'],
            ['attendance', 'My Attendance', 'employee-portal.attendance-logs', 'clock'],
            ['monthly-attendance', 'Monthly Attendance', 'employee-portal.monthly-attendances', 'calendar'],
            ['payrolls', 'My Payrolls', 'employee-portal.payrolls', 'wallet'],
            ['requests', 'My Requests', 'employee-portal.personnel-requests.index', 'send'],
            ['information', 'My Information', 'employee-portal.employee.show', 'user-card'],
        ] as $index => [$id, $label, $route, $icon]) {
            $link("core.portal.$id", $label, $route, 'core.portal', ($index + 1) * 100, [], [], self::ICONS[$icon]);
        }

        // Administration and system settings
        $group('core.management', 'Management', null, 1000, [], self::ICONS['management']);
        $group('core.management.access', 'Access control', 'core.management', 100, ['access-super-admin-panel'], self::ICONS['access']);
        $link('core.management.access.roles', 'Roles', 'roles.index', 'core.management.access', 100, ['access-super-admin-panel'], [], self::ICONS['shield-check']);
        $link('core.management.access.permissions', 'Permissions', 'permissions.index', 'core.management.access', 200, ['access-super-admin-panel'], [], self::ICONS['key']);
        $group('core.management.hr-organization', 'HR & Organization', 'core.management', 200, [
            'hr.org-charts.index', 'hr.organization-units.index', 'attendance.work-shifts.index',
            'salary.tax-slabs.index', 'salary.work-sites.index', 'salary.work-site-contracts.index', 'salary.public-holidays.index',
            'salary.payroll-elements.index', 'salary.salary-decrees.index',
        ], self::ICONS['organization']);
        foreach ([
            ['organization-charts', 'Organization Chart', 'hr.org-charts.index', 'sitemap'],
            ['organization-units', 'Organization Units', 'hr.organization-units.index', 'branch'],
            ['work-shifts', 'Work Shifts', 'attendance.work-shifts.index', 'clock'],
            ['tax-slabs', 'Yearly Tax Slabs', 'salary.tax-slabs.index', 'percent'],
            ['work-sites', 'Work Sites', 'salary.work-sites.index', 'map-pin'],
            ['work-site-contracts', 'Work Site Contracts', 'salary.work-site-contracts.index', 'file-signature'],
            ['public-holidays', 'Public Holidays', 'salary.public-holidays.index', 'sun'],
            ['payroll-elements', 'Payroll Elements', 'salary.payroll-elements.index', 'sliders'],
            ['salary-decrees', 'Salary Decrees', 'salary.salary-decrees.index', 'scroll'],
        ] as $index => [$id, $label, $route, $icon]) {
            $link("core.management.hr-organization.$id", $label, $route, 'core.management.hr-organization', ($index + 1) * 100, [$route], [], self::ICONS[$icon]);
        }
        $group('core.management.finance', 'Finance', 'core.management', 300, ['bank-accounts.index', 'banks.index', 'chequebooks.index', 'subjects.index', 'documents.sort-numbers'], self::ICONS['finance']);
        foreach ([
            ['subjects', 'Subjects', 'subjects.index', 'subjects'],
            ['bank-accounts', 'Bank Accounts', 'bank-accounts.index', 'credit-card'],
            ['banks', 'Banks', 'banks.index', 'bank'],
            ['chequebooks', 'Chequebooks', 'chequebooks.index', 'cheque-book'],
            ['sort-documents', 'Sort Documents Number', 'documents.sort-numbers', 'sort'],
        ] as $index => [$id, $label, $route, $icon]) {
            $link("core.management.finance.$id", $label, $route, 'core.management.finance', ($index + 1) * 100, [$route], [], self::ICONS[$icon]);
        }
        $group('core.management.system', 'System', 'core.management', 400, ['access-super-admin-panel', 'companies.index', 'fiscal-years.index', 'users.index', 'configs.index', 'backups.create'], self::ICONS['system']);
        foreach ([
            ['companies', 'Companies', 'companies.index', ['access-super-admin-panel', 'companies.index'], 'building'],
            ['fiscal-years', 'Fiscal years', 'fiscal-years.index', ['access-super-admin-panel', 'fiscal-years.index'], 'calendar'],
            ['users', 'Users', 'users.index', ['access-super-admin-panel', 'users.index'], 'users'],
            ['configs', 'Configs', 'configs.index', ['configs.index'], 'system'],
            ['backup', 'Backup', 'backups.create', ['backups.create'], 'database'],
            ['upload-backup', 'Upload Backup', 'backups.upload', ['backups.create'], 'upload'],
        ] as $index => [$id, $label, $route, $permissions, $icon]) {
            $link("core.management.system.$id", $label, $route, 'core.management.system', ($index + 1) * 100, $permissions, [], self::ICONS[$icon]);
        }
        $link('core.management.system.activity-logs', 'Activity log', 'management.activity-logs.index', 'core.management.system', 700, ['access-super-admin-panel'], [], self::ICONS['activity']);
        $link('core.management.system.settings', 'Settings', 'management.settings', 'core.management.system', 800, ['access-super-admin-panel'], [], self::ICONS['gear']);
        $link('core.management.about', 'About', 'about', 'core.management', 500, [], [], self::ICONS['info']);

        return array_map(static function (array $definition): array {
            $definition['permissionMode'] = 'any';
            $definition['visible'] = null;

            return $definition;
        }, $items);
    }
}
