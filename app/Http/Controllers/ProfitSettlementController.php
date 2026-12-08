<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\ProfitSettlement;
use App\Services\ProfitSettlementService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfitSettlementController extends Controller
{
    public function __construct(private readonly ProfitSettlementService $service) {}

    public function index(): View
    {
        [$weekStart, $weekEnd] = ProfitSettlementService::weekRange(Carbon::now());

        $settlements = ProfitSettlement::query()->orderByDesc('week_start')->paginate(20);

        return view('profit-settlements.index', [
            'settlements' => $settlements,
            'defaultWeekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'teamPercent' => (float) config('woocommerce.team_share_percent', 50),
            'vatPercent' => (float) config('woocommerce.settlement_vat_percent', 10),
            'yearProfit' => (float) ProfitSettlement::query()->sum('gross_profit'),
            'yearTeam' => (float) ProfitSettlement::query()->sum('team_share'),
            'yearInvestor' => (float) ProfitSettlement::query()->sum('investor_share'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'week_start' => ['required', 'string', 'max:20'],
        ]);

        $weekStart = Carbon::parse(jalaliInputToGregorian($validated['week_start']));

        $settlement = $this->service->generate($weekStart, $request->user());

        return redirect()->route('profit-settlements.show', $settlement)
            ->with('success', __('Weekly settlement calculated successfully.'));
    }

    public function show(ProfitSettlement $profitSettlement): View
    {
        $investors = Investor::query()->where('is_active', true)->orderBy('name')->get();

        $totalInvestorPercent = (float) $investors->sum('share_percent');
        $allocations = $investors->map(function (Investor $investor) use ($profitSettlement, $totalInvestorPercent) {
            $weight = $totalInvestorPercent > 0 ? (float) $investor->share_percent / $totalInvestorPercent : 0;
            $investor->allocated_share = round((float) $profitSettlement->investor_share * $weight, 2);
            $investor->allocated_vat = round((float) $profitSettlement->investor_vat * $weight, 2);

            return $investor;
        });

        $payments = $profitSettlement->payments()->with('investor')->get();
        $payable = $profitSettlement->totalTeamPayable() + $profitSettlement->totalInvestorPayable();
        $paid = (float) $payments->sum('amount');

        return view('profit-settlements.show', [
            'settlement' => $profitSettlement,
            'investors' => $allocations,
            'payments' => $payments->sortByDesc('paid_at')->values(),
            'paidTotal' => $paid,
            'remainingTotal' => max(0, $payable - $paid),
        ]);
    }

    /**
     * Record a bank deposit paid out of this settlement, with the details needed
     * to trace it later: amount, deposit reference, date and time, and both
     * sides of the transfer.
     */
    public function storePayment(Request $request, ProfitSettlement $profitSettlement): RedirectResponse
    {
        $request->merge(['amount' => toEnglish((string) $request->input('amount'))]);

        $validated = $request->validate([
            'party' => ['required', 'in:team,investor'],
            'investor_id' => [
                'nullable',
                'integer',
                'required_if:party,investor',
                Rule::exists('investors', 'id')->where('fiscal_year_id', $profitSettlement->fiscal_year_id),
            ],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference' => ['required', 'string', 'max:100'],
            'paid_date' => ['required', 'string', 'max:20'],
            'paid_time' => ['required', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'source_account_name' => ['required', 'string', 'max:150'],
            'source_account_number' => ['required', 'string', 'max:60'],
            'destination_account_name' => ['required', 'string', 'max:150'],
            'destination_account_number' => ['required', 'string', 'max:60'],
        ]);

        $profitSettlement->payments()->create([
            'fiscal_year_id' => $profitSettlement->fiscal_year_id,
            'party' => $validated['party'],
            'investor_id' => $validated['party'] === 'investor' ? (int) $validated['investor_id'] : null,
            'amount' => (float) $validated['amount'],
            'reference' => $validated['reference'],
            'paid_at' => Carbon::parse(jalaliInputToGregorian($validated['paid_date'], 'paid_date').' '.$validated['paid_time']),
            'source_account_name' => $validated['source_account_name'],
            'source_account_number' => $validated['source_account_number'],
            'destination_account_name' => $validated['destination_account_name'],
            'destination_account_number' => $validated['destination_account_number'],
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', __('Deposit recorded.'));
    }

    public function confirm(ProfitSettlement $profitSettlement): RedirectResponse
    {
        if ($profitSettlement->status === 'draft') {
            $profitSettlement->update(['status' => 'confirmed']);
        }

        return back()->with('success', __('Weekly settlement confirmed.'));
    }

    public function markPaid(ProfitSettlement $profitSettlement): RedirectResponse
    {
        $profitSettlement->update(['status' => 'paid']);

        return back()->with('success', __('Weekly settlement marked as paid.'));
    }

    public function print(Request $request, ProfitSettlement $profitSettlement, string $party): View
    {
        abort_unless(in_array($party, ['team', 'investor'], true), 404);

        $investors = $party === 'investor'
            ? Investor::query()->where('is_active', true)->orderBy('name')->get()
            : collect();

        $totalInvestorPercent = (float) $investors->sum('share_percent');
        $investors->each(function (Investor $investor) use ($profitSettlement, $totalInvestorPercent) {
            $weight = $totalInvestorPercent > 0 ? (float) $investor->share_percent / $totalInvestorPercent : 0;
            $investor->allocated_share = round((float) $profitSettlement->investor_share * $weight, 2);
            $investor->allocated_vat = round((float) $profitSettlement->investor_vat * $weight, 2);
        });

        return view('profit-settlements.print', [
            'settlement' => $profitSettlement,
            'party' => $party,
            'investors' => $investors,
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }
}
