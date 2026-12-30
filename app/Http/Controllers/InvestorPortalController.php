<?php

namespace App\Http\Controllers;

use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use App\Services\InvestorPortfolioService;
use Carbon\Carbon;
use Cookie;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvestorPortalController extends Controller
{
    public function __construct(private readonly InvestorPortfolioService $portfolio) {}

    public function dashboard(): View
    {
        $investor = $this->currentInvestor();
        $investor->load('capitalTransactions');

        [$fiscalStart, $fiscalEnd] = FiscalYear::findOrFail(getActiveFiscalYear())->range();
        $summary = $this->portfolio->summary($investor, $fiscalStart, $fiscalEnd);

        return view('investor-portal.dashboard', [
            'investor' => $investor,
            'totals' => $summary['totals'],
            'capitalProfits' => $this->portfolio->capitalProfits($investor, $fiscalStart, $fiscalEnd),
        ]);
    }

    public function capital(Request $request, InvestorCapitalTransaction $transaction): View
    {
        $investor = $this->currentInvestor();

        abort_unless((int) $transaction->investor_id === (int) $investor->id, 404);

        [$start, $end] = $this->resolvePeriod($request);

        return view('investors.capital-show', [
            'investor' => $investor,
            'capital' => $transaction,
            'investment' => $this->portfolio->investmentSummary($investor, $transaction, $start, $end),
            'periodStart' => convertToJalali($start, true),
            'periodEnd' => convertToJalali($end, true),
            'filterActive' => $request->filled('start_date') || $request->filled('end_date'),
            'readOnly' => true,
        ]);
    }

    private function currentInvestor(): Investor
    {
        $user = auth()->user();

        $investor = Investor::query()->where('user_id', $user->id)->first();

        if (! $investor) {
            $investor = Investor::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->first();

            abort_unless($investor, 403);

            $user->fiscalYears()->syncWithoutDetaching([$investor->fiscal_year_id]);
            Cookie::queue('active-fiscal-year-id', $investor->fiscal_year_id, 362 * 24 * 60);
            config([
                'active-fiscal-year-id' => $investor->fiscal_year_id,
                'active-company-name' => $investor->fiscalYear?->company?->name,
                'active-company-fiscal-year' => $investor->fiscalYear?->year,
            ]);
        }

        abort_unless($investor->is_active, 403, __('Access denied. You must be registered as an investor to access this view.'));

        return $investor;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(Request $request): array
    {
        $fiscalYear = FiscalYear::findOrFail(getActiveFiscalYear());
        [$fiscalStart, $fiscalEnd] = $fiscalYear->range();

        $start = $request->filled('start_date')
            ? Carbon::parse(jalaliInputToGregorian((string) $request->input('start_date'), 'start_date'))->startOfDay()
            : $fiscalStart->copy()->startOfDay();

        $end = $request->filled('end_date')
            ? Carbon::parse(jalaliInputToGregorian((string) $request->input('end_date'), 'end_date'))->startOfDay()
            : $fiscalEnd->copy()->startOfDay();

        if ($start->isAfter($end)) {
            throw ValidationException::withMessages([
                'start_date' => __('Start date cannot be greater than end date.'),
            ]);
        }

        return [$start, $end];
    }
}
