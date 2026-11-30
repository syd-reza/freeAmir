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
        $link('core.invoices.dashboard', 'Invoice Dashboard', 'invoices.dashboard', 'core.invoices', 100, ['invoices.dashboard']);
        $group('core.invoices.sales', 'Sales', 'core.invoices', 200, ['invoices.index', 'invoices.moadian-histories.index']);
        $link('core.invoices.sales.sell', 'Sell List', 'invoices.index', 'core.invoices.sales', 100, ['invoices.index'], ['invoice_type' => 'sell']);
        $link('core.invoices.sales.return-sell', 'Return Sell List', 'invoices.index', 'core.invoices.sales', 200, ['invoices.index'], ['invoice_type' => 'return_sell']);
        $link('core.invoices.sales.voided-sell', 'Voided Sell', 'invoices.index', 'core.invoices.sales', 300, ['invoices.index'], ['invoice_type' => 'void']);
        $link('core.invoices.sales.moadian-histories', 'Moadian Histories', 'invoices.moadian-histories.index', 'core.invoices.sales', 400, ['invoices.moadian-histories.index']);
        $group('core.invoices.purchases', 'Purchases', 'core.invoices', 300, ['invoices.index', 'ancillary-costs.index']);
        $link('core.invoices.purchases.buy', 'Buy List', 'invoices.index', 'core.invoices.purchases', 100, ['invoices.index'], ['invoice_type' => 'buy']);
        $link('core.invoices.purchases.buy-service', 'Buy Service', 'invoices.index', 'core.invoices.purchases', 200, ['invoices.index'], ['invoice_type' => 'buy', 'service_buy' => '1']);
        $link('core.invoices.purchases.return-buy', 'Return Buy List', 'invoices.index', 'core.invoices.purchases', 300, ['invoices.index'], ['invoice_type' => 'return_buy']);
        $link('core.invoices.purchases.service-buy-return', 'Service Buy Return', 'invoices.index', 'core.invoices.purchases', 400, ['invoices.index'], ['invoice_type' => 'return_buy', 'service_buy' => '1']);
        $link('core.invoices.purchases.ancillary-costs', 'Ancillary Cost List', 'ancillary-costs.index', 'core.invoices.purchases', 500, ['ancillary-costs.index']);
        $link('core.invoices.beginning-inventory', 'Beginning Inventory', 'invoices.index', 'core.invoices', 400, ['invoices.index'], ['invoice_type' => 'beginning_inventory']);
        $link('core.invoices.inactive', 'Activate Confirmed Invoices', 'invoices.inactive', 'core.invoices', 500, ['invoices.inactive']);

        // Accounting
        $group('core.accounting', 'Accounting', null, 300, ['documents.index', 'documents.create', 'cheques.index'], self::ICONS['accounting']);
        $link('core.accounting.create-document', 'Create Document', 'documents.create', 'core.accounting', 100, ['documents.create']);
        $link('core.accounting.documents', 'Document List', 'documents.index', 'core.accounting', 200, ['documents.index']);
        $link('core.accounting.cheques', 'Cheque Management', 'cheques.index', 'core.accounting', 300, ['cheques.index']);

        // Operations
        $group('core.warehouse', 'Warehouse', null, 400, ['warehouse.dashboard', 'warehouses.index', 'products.index', 'product-groups.index', 'services.index', 'service-groups.index'], self::ICONS['warehouse']);
        foreach ([
            ['products', 'Products', 'products.index'], ['warehouses', 'Warehouses', 'warehouses.index'],
            ['product-groups', 'Product Groups', 'product-groups.index'], ['services', 'Services', 'services.index'],
            ['service-groups', 'Service Groups', 'service-groups.index'], ['dashboard', 'Warehouse Dashboard', 'warehouse.dashboard'],
        ] as $index => [$id, $label, $route]) {
            $link("core.warehouse.$id", $label, $route, 'core.warehouse', ($index + 1) * 100, [$route]);
        }

        $group('core.crm', 'CRM', null, 500, ['crm.dashboard', 'customers.index', 'customer-groups.index', 'customers.create'], self::ICONS['crm']);
        $link('core.crm.customers', 'Customers', 'customers.index', 'core.crm', 100, ['customers.index']);
        $link('core.invoices.add-customer', 'Add Customer', 'customers.create', 'core.crm', 150, ['customers.create']);
        $link('core.crm.customer-groups', 'Customer Groups', 'customer-groups.index', 'core.crm', 200, ['customer-groups.index']);
        $link('core.crm.dashboard', 'CRM Dashboard', 'crm.dashboard', 'core.crm', 300, ['crm.dashboard']);

        $group('core.store', 'Store', null, 600, ['invoices.create', 'store-sync.index', 'investors.index', 'profit-settlements.index'], self::ICONS['store']);
        $link('core.store.orders', 'Site orders', 'website-orders.index', 'core.store', 100, ['store-sync.index']);
        $link('core.store.manual-order', 'Register manual order', 'invoices.create', 'core.store', 200, ['invoices.create'], ['invoice_type' => 'sell']);
        $link('core.store.investors', 'Investors', 'investors.index', 'core.store', 300, ['investors.index']);
        $link('core.store.settlements', 'Weekly profit settlements', 'profit-settlements.index', 'core.store', 400, ['profit-settlements.index']);

        $group('core.reports', 'Reports', null, 700, [
            'reports.documents', 'reports.journal', 'reports.ledger', 'reports.sub-ledger', 'reports.trial-balance',
            'reports.inventory-turnover', 'commercial-ledgers.index', 'reports.cost-income', 'budgets.index', 'reports.company-overview',
        ], self::ICONS['reports']);
        $link('core.reports.company-overview', 'Company overview', 'reports.company-overview', 'core.reports', 100, ['reports.company-overview']);
        $link('core.reports.cost-income', 'Cost and Income Dashboard', 'reports.cost-income', 'core.reports', 200, ['reports.cost-income']);
        $link('core.reports.monthly-workbench', 'Monthly Income and Expense Workbench', 'budgets.index', 'core.reports', 300, ['budgets.index']);
        $link('core.reports.commercial-ledgers', 'Commercial Ledgers', 'commercial-ledgers.index', 'core.reports', 400, ['commercial-ledgers.index']);
        $group('core.reports.accounting', 'Accounting', 'core.reports', 500, [
            'reports.documents', 'reports.journal', 'reports.ledger', 'reports.sub-ledger', 'reports.trial-balance', 'reports.inventory-turnover',
        ]);
        foreach ([
            ['documents', 'Documents Report', 'reports.documents'],
            ['journal', 'Journal', 'reports.journal'],
            ['ledger', 'Ledger', 'reports.ledger'],
            ['sub-ledger', 'Sub Ledger', 'reports.sub-ledger'],
            ['trial-balance', 'Trial Balance', 'reports.trial-balance'],
            ['inventory-turnover', 'Inventory Turnover', 'reports.inventory-turnover'],
        ] as $index => [$id, $label, $route]) {
            $link("core.reports.accounting.$id", $label, $route, 'core.reports.accounting', ($index + 1) * 100, [$route]);
        }

        $group('core.hr', 'HR', null, 800, ['salary.payrolls.dashboard', 'salary.payrolls.index', 'hr.employees.index', 'hr.personnel-requests.index', 'attendance.attendance-logs.index', 'attendance.monthly-attendances.index'], self::ICONS['hr']);
        foreach ([
            ['employees', 'Employees', 'hr.employees.index'], ['payrolls', 'Payrolls', 'salary.payrolls.index'],
            ['personnel-requests', 'Personnel Requests', 'hr.personnel-requests.index'],
            ['attendance-logs', 'Attendance Logs', 'attendance.attendance-logs.index'], ['monthly-attendances', 'Monthly Attendances', 'attendance.monthly-attendances.index'],
            ['payroll-dashboard', 'Payroll Dashboard', 'salary.payrolls.dashboard'],
        ] as $index => [$id, $label, $route]) {
            $link("core.hr.$id", $label, $route, 'core.hr', ($index + 1) * 100, [$route]);
        }

        $group('core.portal', 'My Portal', null, 900, ['employee-portal.dashboard'], self::ICONS['portal']);
        foreach ([
            ['dashboard', 'Dashboard', 'employee-portal.dashboard'],
            ['attendance', 'My Attendance', 'employee-portal.attendance-logs'],
            ['monthly-attendance', 'Monthly Attendance', 'employee-portal.monthly-attendances'],
            ['payrolls', 'My Payrolls', 'employee-portal.payrolls'],
            ['requests', 'My Requests', 'employee-portal.personnel-requests.index'],
            ['information', 'My Information', 'employee-portal.employee.show'],
        ] as $index => [$id, $label, $route]) {
            $link("core.portal.$id", $label, $route, 'core.portal', ($index + 1) * 100);
        }

        // Administration and system settings
        $group('core.management', 'Management', null, 1000, [], self::ICONS['management']);
        $group('core.management.access', 'Access control', 'core.management', 100, ['access-super-admin-panel'], self::ICONS['access']);
        $link('core.management.access.roles', 'Roles', 'roles.index', 'core.management.access', 100, ['access-super-admin-panel']);
        $link('core.management.access.permissions', 'Permissions', 'permissions.index', 'core.management.access', 200, ['access-super-admin-panel']);
        $group('core.management.hr-organization', 'HR & Organization', 'core.management', 200, [
            'hr.org-charts.index', 'hr.organization-units.index', 'attendance.work-shifts.index',
            'salary.tax-slabs.index', 'salary.work-sites.index', 'salary.work-site-contracts.index', 'salary.public-holidays.index',
            'salary.payroll-elements.index', 'salary.salary-decrees.index',
        ], self::ICONS['organization']);
        foreach ([
            ['organization-charts', 'Organization Chart', 'hr.org-charts.index'], ['organization-units', 'Organization Units', 'hr.organization-units.index'],
            ['work-shifts', 'Work Shifts', 'attendance.work-shifts.index'],
            ['tax-slabs', 'Yearly Tax Slabs', 'salary.tax-slabs.index'], ['work-sites', 'Work Sites', 'salary.work-sites.index'],
            ['work-site-contracts', 'Work Site Contracts', 'salary.work-site-contracts.index'], ['public-holidays', 'Public Holidays', 'salary.public-holidays.index'],
            ['payroll-elements', 'Payroll Elements', 'salary.payroll-elements.index'], ['salary-decrees', 'Salary Decrees', 'salary.salary-decrees.index'],
        ] as $index => [$id, $label, $route]) {
            $link("core.management.hr-organization.$id", $label, $route, 'core.management.hr-organization', ($index + 1) * 100, [$route]);
        }
        $group('core.management.finance', 'Finance', 'core.management', 300, ['bank-accounts.index', 'banks.index', 'chequebooks.index', 'subjects.index', 'documents.sort-numbers'], self::ICONS['finance']);
        foreach ([
            ['subjects', 'Subjects', 'subjects.index'], ['bank-accounts', 'Bank Accounts', 'bank-accounts.index'], ['banks', 'Banks', 'banks.index'],
            ['chequebooks', 'Chequebooks', 'chequebooks.index'], ['sort-documents', 'Sort Documents Number', 'documents.sort-numbers'],
        ] as $index => [$id, $label, $route]) {
            $link("core.management.finance.$id", $label, $route, 'core.management.finance', ($index + 1) * 100, [$route]);
        }
        $group('core.management.system', 'System', 'core.management', 400, ['access-super-admin-panel', 'companies.index', 'fiscal-years.index', 'users.index', 'configs.index', 'backups.create'], self::ICONS['system']);
        foreach ([
            ['companies', 'Companies', 'companies.index', ['access-super-admin-panel', 'companies.index']], ['fiscal-years', 'Fiscal years', 'fiscal-years.index', ['access-super-admin-panel', 'fiscal-years.index']],
            ['users', 'Users', 'users.index', ['access-super-admin-panel', 'users.index']], ['configs', 'Configs', 'configs.index', ['configs.index']],
            ['backup', 'Backup', 'backups.create', ['backups.create']], ['upload-backup', 'Upload Backup', 'backups.upload', ['backups.create']],
        ] as $index => [$id, $label, $route, $permissions]) {
            $link("core.management.system.$id", $label, $route, 'core.management.system', ($index + 1) * 100, $permissions);
        }
        $link('core.management.system.activity-logs', 'Activity log', 'management.activity-logs.index', 'core.management.system', 700, ['access-super-admin-panel']);
        $link('core.management.system.settings', 'Settings', 'management.settings', 'core.management.system', 800, ['access-super-admin-panel']);
        $link('core.management.about', 'About', 'about', 'core.management', 500);

        return array_map(static function (array $definition): array {
            $definition['permissionMode'] = 'any';
            $definition['visible'] = null;

            return $definition;
        }, $items);
    }
}
