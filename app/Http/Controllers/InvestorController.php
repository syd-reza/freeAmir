<?php

namespace App\Http\Controllers;

use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use App\Models\InvestorPurchase;
use App\Models\Product;
use App\Services\InvestorPortfolioService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvestorController extends Controller
{
    public function __construct(private readonly InvestorPortfolioService $portfolio) {}

    public function index(): View
    {
        $investors = Investor::query()->withCount('capitalTransactions')->orderBy('name')->get();

        return view('investors.index', [
            'investors' => $investors,
            'totalCapital' => (float) $investors->sum('capital_amount'),
        ]);
    }

    public function create(): View
    {
        return view('investors.create', ['investor' => new Investor]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateInvestor($request);

        DB::transaction(function () use ($validated) {
            $initialCapital = (float) ($validated['initial_capital'] ?? 0);
            unset($validated['initial_capital']);

            $validated['capital_amount'] = $initialCapital;
            $investor = Investor::create($validated);

            if ($initialCapital > 0) {
                $investor->capitalTransactions()->create([
                    'type' => 'deposit',
                    'amount' => $initialCapital,
                    'date' => now()->toDateString(),
                    'description' => __('Initial capital'),
                ]);
            }
        });

        return redirect()->route('investors.index')->with('success', __('Investor created successfully.'));
    }

    public function edit(Investor $investor): View
    {
        return view('investors.edit', compact('investor'));
    }

    public function update(Request $request, Investor $investor): RedirectResponse
    {
        $validated = $this->validateInvestor($request, $investor);
        unset($validated['initial_capital']);

        $investor->update($validated);

        return redirect()->route('investors.index')->with('success', __('Investor updated successfully.'));
    }

    public function show(Investor $investor): View
    {
        $investor->load('capitalTransactions');

        [$fiscalStart, $fiscalEnd] = FiscalYear::findOrFail(getActiveFiscalYear())->range();

        return view('investors.show', [
            'investor' => $investor,
            'capitalProfits' => $this->portfolio->capitalProfits($investor, $fiscalStart, $fiscalEnd),
        ]);
    }

    public function showCapital(Request $request, Investor $investor, InvestorCapitalTransaction $transaction): View
    {
        abort_unless((int) $transaction->investor_id === (int) $investor->id, 404);

        [$start, $end] = $this->resolvePeriod($request);

        return view('investors.capital-show', [
            'investor' => $investor,
            'capital' => $transaction,
            'investment' => $this->portfolio->investmentSummary($investor, $transaction, $start, $end),
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'code']),
            'periodStart' => convertToJalali($start, true),
            'periodEnd' => convertToJalali($end, true),
        ]);
    }

    public function destroy(Investor $investor): RedirectResponse
    {
        $investor->delete();

        return redirect()->route('investors.index')->with('success', __('Investor deleted successfully.'));
    }

    public function storeCapital(Request $request, Investor $investor): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:deposit,withdraw'],
            'amount' => ['required', 'numeric', 'min:1'],
            'date' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        $amount = (float) $validated['amount'];

        if ($validated['type'] === 'withdraw' && $amount > (float) $investor->capital_amount) {
            throw ValidationException::withMessages([
                'amount' => __('The withdrawal amount cannot exceed the current capital.'),
            ]);
        }

        DB::transaction(function () use ($investor, $validated, $amount) {
            $investor->capitalTransactions()->create([
                'type' => $validated['type'],
                'amount' => $amount,
                'date' => jalaliInputToGregorian($validated['date']),
                'description' => $validated['description'] ?? null,
            ]);

            $investor->capital_amount = $validated['type'] === 'deposit'
                ? (float) $investor->capital_amount + $amount
                : (float) $investor->capital_amount - $amount;
            $investor->save();
        });

        return redirect()->route('investors.show', $investor)->with('success', __('Capital transaction recorded successfully.'));
    }

    public function destroyCapital(Investor $investor, InvestorCapitalTransaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->investor_id === (int) $investor->id, 404);

        DB::transaction(function () use ($investor, $transaction) {
            $investor->capital_amount = $transaction->type === 'deposit'
                ? (float) $investor->capital_amount - (float) $transaction->amount
                : (float) $investor->capital_amount + (float) $transaction->amount;
            $investor->save();

            $transaction->delete();
        });

        return redirect()->route('investors.show', $investor)->with('success', __('Capital transaction deleted successfully.'));
    }

    public function storePurchase(Request $request, Investor $investor): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'investor_capital_transaction_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'date' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        $capitalId = (int) $validated['investor_capital_transaction_id'];

        $belongsToInvestor = $investor->capitalTransactions()
            ->whereKey($capitalId)
            ->where('type', 'deposit')
            ->exists();

        if (! $belongsToInvestor) {
            throw ValidationException::withMessages([
                'investor_capital_transaction_id' => __('The selected capital deposit does not belong to this investor.'),
            ]);
        }

        $investor->purchases()->create([
            'investor_capital_transaction_id' => $capitalId,
            'product_id' => $validated['product_id'],
            'quantity' => (float) $validated['quantity'],
            'unit_price' => (float) $validated['unit_price'],
            'date' => jalaliInputToGregorian($validated['date']),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('investors.capital', [$investor, $capitalId])->with('success', __('Product purchase recorded successfully.'));
    }

    public function destroyPurchase(Investor $investor, InvestorPurchase $purchase): RedirectResponse
    {
        abort_unless((int) $purchase->investor_id === (int) $investor->id, 404);

        $capitalId = (int) $purchase->investor_capital_transaction_id;

        $purchase->delete();

        return redirect()->route('investors.capital', [$investor, $capitalId])->with('success', __('Product purchase deleted successfully.'));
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

    private function validateInvestor(Request $request, ?Investor $investor = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'national_id' => ['nullable', 'string', 'max:20'],
            'share_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'initial_capital' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['initial_capital'] = $validated['initial_capital'] ?? 0;

        return $validated;
    }
}
