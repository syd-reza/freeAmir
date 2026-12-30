<?php

namespace App\Http\Controllers;

use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use App\Models\Invoice;
use App\Services\InvestorAccountService;
use App\Services\InvestorPortfolioService;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvestorController extends Controller
{
    public function __construct(
        private readonly InvestorPortfolioService $portfolio,
        private readonly InvestorAccountService $accounts,
    ) {}

    public function index(): View
    {
        $investors = Investor::query()
            ->withCount('capitalTransactions')
            ->withMax('capitalTransactions', 'date')
            ->orderBy('name')
            ->get();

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

            $this->accounts->sync($investor);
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

        DB::transaction(function () use ($investor, $validated) {
            $investor->update($validated);
            $this->accounts->sync($investor);
        });

        return redirect()->route('investors.index')->with('success', __('Investor updated successfully.'));
    }

    public function show(Investor $investor): View
    {
        $investor->load('capitalTransactions');

        [$fiscalStart, $fiscalEnd] = FiscalYear::findOrFail(getActiveFiscalYear())->range();

        return view('investors.show', [
            'investor' => $investor,
            'capitalProfits' => $this->portfolio->capitalProfits($investor, $fiscalStart, $fiscalEnd),
            'invoiceCounts' => $this->invoiceCounts($investor),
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
            'periodStart' => convertToJalali($start, true),
            'periodEnd' => convertToJalali($end, true),
            'filterActive' => $request->filled('start_date') || $request->filled('end_date'),
        ]);
    }

    public function destroy(Investor $investor): RedirectResponse
    {
        $investor->delete();
        $this->accounts->deleteUnusedAccount($investor);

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

    public function destroyCapital(Request $request, Investor $investor, InvestorCapitalTransaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->investor_id === (int) $investor->id, 404);

        $invoiceCount = (int) ($this->invoiceCounts($investor)[$transaction->id] ?? 0);

        // Purchase invoices financed by this capital will stay without any investment,
        // so the user must confirm this consequence before the capital is removed.
        if ($invoiceCount > 0 && ! $request->boolean('confirm')) {
            return redirect()->route('investors.show', $investor)->with('warning', __('This investment has :count purchase invoices. Confirm that you want to delete it anyway.', [
                'count' => localizeNumber($invoiceCount),
            ]));
        }

        DB::transaction(function () use ($investor, $transaction) {
            Invoice::where('investor_capital_transaction_id', $transaction->id)
                ->update(['investor_capital_transaction_id' => null]);

            $investor->capital_amount = $transaction->type === 'deposit'
                ? (float) $investor->capital_amount - (float) $transaction->amount
                : (float) $investor->capital_amount + (float) $transaction->amount;
            $investor->save();

            $transaction->delete();
        });

        return redirect()->route('investors.show', $investor)->with('success', __('Capital transaction deleted successfully.'));
    }

    /**
     * Cut the link between a purchase invoice and the investment that financed it.
     */
    public function detachInvestmentInvoice(Investor $investor, InvestorCapitalTransaction $transaction, Invoice $invoice): RedirectResponse
    {
        $this->ensureInvestmentInvoice($investor, $transaction, $invoice);

        $invoice->investor_capital_transaction_id = null;
        $invoice->save();

        return redirect()->route('investors.capital', [$investor, $transaction])
            ->with('investment_invoice_undo', [
                'message' => __('Purchase invoice detached from this investment successfully.'),
                'url' => route('investors-capital.attach-invoice', [$investor, $transaction, $invoice]),
                'method' => 'PATCH',
                'action_label' => __('Undo'),
            ]);
    }

    /**
     * Link a detached purchase invoice to the investment again.
     */
    public function attachInvestmentInvoice(Investor $investor, InvestorCapitalTransaction $transaction, Invoice $invoice): RedirectResponse
    {
        abort_unless((int) $transaction->investor_id === (int) $investor->id, 404);
        abort_unless((int) $invoice->investor_id === (int) $investor->id, 404);

        if ($invoice->investor_capital_transaction_id !== null) {
            return redirect()->route('investors.capital', [$investor, $transaction])
                ->with('warning', __('The invoice cannot be linked to this investment again.'));
        }

        $invoice->investor_capital_transaction_id = $transaction->id;
        $invoice->save();

        return redirect()->route('investors.capital', [$investor, $transaction])
            ->with('success', __('The invoice is linked to this investment again.'));
    }

    /**
     * Delete a purchase invoice that was financed by the investment.
     */
    public function destroyInvestmentInvoice(Request $request, Investor $investor, InvestorCapitalTransaction $transaction, Invoice $invoice): RedirectResponse
    {
        $this->ensureInvestmentInvoice($investor, $transaction, $invoice);

        abort_unless(
            $request->user()->can('invoices.destroy') || $request->user()->can('invoices.*'),
            403
        );

        InvoiceService::deleteInvoice($invoice->id);

        return redirect()->route('investors.capital', [$investor, $transaction])
            ->with('success', __('Purchase invoice deleted successfully.'));
    }

    /**
     * @return array<int, int> purchase invoice count keyed by capital transaction id
     */
    private function invoiceCounts(Investor $investor): array
    {
        return Invoice::query()
            ->whereIn('investor_capital_transaction_id', $investor->capitalTransactions()->pluck('id'))
            ->selectRaw('investor_capital_transaction_id, COUNT(*) as invoice_count')
            ->groupBy('investor_capital_transaction_id')
            ->pluck('invoice_count', 'investor_capital_transaction_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    private function ensureInvestmentInvoice(Investor $investor, InvestorCapitalTransaction $transaction, Invoice $invoice): void
    {
        abort_unless((int) $transaction->investor_id === (int) $investor->id, 404);
        abort_unless((int) $invoice->investor_id === (int) $investor->id, 404);
        abort_unless((int) $invoice->investor_capital_transaction_id === (int) $transaction->id, 404);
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
