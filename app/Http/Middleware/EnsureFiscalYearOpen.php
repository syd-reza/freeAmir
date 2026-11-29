<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Services\FiscalYearMutationGuard;
use Closure;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFiscalYearOpen
{
    public function __construct(private readonly FiscalYearMutationGuard $fiscalYearMutationGuard) {}

    /**
     * Reject mutations against closed fiscal-year data.
     *
     * Read-only requests remain available, and the fiscal-year creation and closing workflows have their own explicit state transitions.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isExempt($request)) {
            return $next($request);
        }

        $subject = $this->routeSubject($request);
        $destination = $request->input('target_fiscal_year_id') ?? $request->input('fiscal_year_id') ?? $request->route('target_fiscal_year_id');

        $this->fiscalYearMutationGuard->ensureOpen($subject, $destination);

        // Nested records can have a different owner from the first route parameter.
        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            // The user is only the account to link; the active year owns the new employee.
            if ($request->routeIs('users.create-employee') && $parameter === $request->route('user')) {
                continue;
            }

            if ($parameter instanceof EloquentModel && $parameter !== $subject) {
                $this->fiscalYearMutationGuard->ensureOpen($parameter);
            }
        }

        return $next($request);
    }

    private function isExempt(Request $request): bool
    {
        if ($request->isMethod('GET')) {
            // Shared records and new fiscal years stay available after closure.
            if ($request->routeIs([
                'api-tokens.create',
                'backups.create',
                'companies.create',
                'companies.edit',
                'configs.create',
                'fiscal-years.create',
                'users.create',
                'users.edit',
            ])) {
                return true;
            }

            // Every other form screen creates or edits data owned by the active year, so
            // the wildcard policies below keep newly added resources covered automatically.
            return ! $request->routeIs([
                '*.create',
                '*.edit',
                '*.bulk-create',
                '*.import',
                'documents.duplicate',
                'warehouses.transfer',
                'invoices.void-form',
                'employee-portal.change-employee-information',
                'attendance.attendance-logs.import.preview',
            ]);
        }

        return $request->routeIs([
            'fiscal-years.store',
            'companies.store',
            'companies.update',
            'companies.test-moadian-connection',
            'api-tokens.store',
            'api-tokens.destroy',
            'users.verify',
            'users.impersonate',
            'users.store',
            'users.update',
            'users.destroy',
            'permissions.*',
            'roles.*',
            'report',
            'registered-user.company.store',
            'backups.export',
            'backups.import',
            'documents.export.download',
            'invoices.export',
            'reports.documents.export',
            'attendance.attendance-logs.import.preview',
            'commercial-ledgers.store',
            'commercial-ledgers.destroy',
            'companies.close-fiscal-year',
            'companies.closing-wizard',
            'companies.closing-wizard.step1',
            'companies.closing-wizard.step3',
            'companies.closing-wizard.recalculate',
            'companies.closing-wizard.recreate-opening',
        ]);
    }

    private function routeSubject(Request $request): EloquentModel|int|null
    {
        if ($request->routeIs('users.create-employee')) {
            return null;
        }

        if ($request->routeIs('configs.*')) {
            return getActiveFiscalYear();
        }

        foreach ($request->route()?->parameters() ?? [] as $key => $parameter) {
            if ($parameter instanceof EloquentModel) {
                if ($parameter instanceof Company && $request->routeIs('companies.update')) {
                    continue;
                }

                return $parameter;
            }

            if (in_array($key, ['fiscal_year', 'fiscalYear'], true) && (is_int($parameter) || (is_string($parameter) && ctype_digit($parameter)))) {
                return $parameter;
            }
        }

        return null;
    }
}
