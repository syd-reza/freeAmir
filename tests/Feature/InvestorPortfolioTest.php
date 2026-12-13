<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\User;
use App\Services\InvestorPortfolioService;
use App\Services\SalesProfitService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Helpers\InvoiceTestHelper;
use Tests\Helpers\SeederHelper;
use Tests\TestCase;

class InvestorPortfolioTest extends TestCase
{
    use InvoiceTestHelper, RefreshDatabase, SeederHelper;

    protected int $fiscalYearId;

    protected Customer $customer;

    protected Product $product;

    protected Investor $firstInvestor;

    protected Investor $secondInvestor;

    protected int $nextInvoiceNumber = 5000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->setLocale('en');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->fiscalYearId = FiscalYear::factory()->create(['year' => 1405])->id;
        config(['active-fiscal-year-id' => $this->fiscalYearId]);
        Cache::forever('active_fiscal_year_id', $this->fiscalYearId);

        $this->importSubjects($this->fiscalYearId);
        $this->importConfigs($this->fiscalYearId);

        ProductGroup::factory()->withSubjects()->create(['fiscal_year_id' => $this->fiscalYearId]);
        $group = CustomerGroup::factory()->withSubject()->create(['fiscal_year_id' => $this->fiscalYearId]);
        $this->customer = Customer::factory()->withGroup($group)->withSubject()->create(['fiscal_year_id' => $this->fiscalYearId]);

        $this->product = $this->createProduct(['quantity' => 200, 'average_cost' => 100]);

        $this->firstInvestor = Investor::create([
            'name' => 'First Investor',
            'share_percent' => 50,
            'is_active' => true,
        ]);

        $this->secondInvestor = Investor::create([
            'name' => 'Second Investor',
            'share_percent' => 50,
            'is_active' => true,
        ]);
    }

    public function test_sales_are_allocated_to_the_earliest_investor_purchase_first(): void
    {
        $this->purchase($this->firstInvestor, 50, 100, '2026-04-01');
        $this->purchase($this->secondInvestor, 20, 120, '2026-04-05');

        $this->sell(60, 200, '2026-04-10');

        $first = $this->summary($this->firstInvestor, '2026-04-01', '2026-04-30');
        $second = $this->summary($this->secondInvestor, '2026-04-01', '2026-04-30');

        $this->assertSame(50.0, $first['totals']['sold_quantity']);
        $this->assertSame(0.0, $first['totals']['remaining_quantity']);
        $this->assertEqualsWithDelta(5000.0, $first['totals']['profit_in_period'], 0.01);

        $this->assertSame(10.0, $second['totals']['sold_quantity']);
        $this->assertSame(10.0, $second['totals']['remaining_quantity']);
        $this->assertEqualsWithDelta(800.0, $second['totals']['profit_in_period'], 0.01);

        $this->assertEqualsWithDelta(1200.0, $second['totals']['remaining_value'], 0.01);
    }

    public function test_profit_can_be_filtered_by_date_range(): void
    {
        $this->purchase($this->firstInvestor, 10, 100, '2026-04-01');

        $this->sell(4, 150, '2026-04-10');
        $this->sell(3, 180, '2026-05-10');

        $april = $this->summary($this->firstInvestor, '2026-04-01', '2026-04-30');
        $wholeSeason = $this->summary($this->firstInvestor, '2026-04-01', '2026-06-30');

        $this->assertSame(4.0, $april['totals']['sold_in_period']);
        $this->assertEqualsWithDelta(200.0, $april['totals']['profit_in_period'], 0.01);
        $this->assertCount(1, $april['allocations']);

        $this->assertSame(7.0, $wholeSeason['totals']['sold_in_period']);
        $this->assertEqualsWithDelta(440.0, $wholeSeason['totals']['profit_in_period'], 0.01);
        $this->assertCount(2, $wholeSeason['allocations']);
        $this->assertSame(3.0, $wholeSeason['totals']['remaining_quantity']);
    }

    public function test_the_investor_page_shows_the_investment_history(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);
        $user->givePermissionTo(Permission::findOrCreate('investors.*'));

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);
        $this->sell(2, 150, '2026-04-10');

        $response = $this->actingAs($user)->get(route('investors.show', $this->firstInvestor));

        $response->assertOk();
        $response->assertSee(__('Investment history'));
        $response->assertSee(__('Investment amount'));
        $response->assertSee(__('View investment details'));
        $response->assertSee(formatNumber(100));
    }

    public function test_the_investment_page_shows_the_products_bought_with_that_capital(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);
        $user->givePermissionTo(Permission::findOrCreate('investors.*'));

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);
        $this->sell(2, 150, '2026-04-10');

        $investment = (app(InvestorPortfolioService::class))->investmentSummary(
            $this->firstInvestor,
            $deposit,
            Carbon::parse('2026-04-01'),
            Carbon::parse('2026-04-30')
        );

        $response = $this->actingAs($user)->get(route('investors.capital', [
            'investor' => $this->firstInvestor,
            'transaction' => $deposit,
            // The test locale is English, so the filters are read as Gregorian dates.
            'start_date' => '2026/04/01',
            'end_date' => '2026/04/30',
        ]));

        $response->assertOk();
        $response->assertSee(__('Purchase lots financed by this capital'));
        $response->assertSee(__('Profit in period'));
        $response->assertSee($this->product->name);

        $this->assertEqualsWithDelta(100.0, $investment['totals']['profit_in_period'], 0.01);
        $this->assertEqualsWithDelta(500.0, $investment['totals']['purchased_cost'], 0.01);
        $this->assertEqualsWithDelta(500.0, $investment['totals']['capital_remaining'], 0.01);
    }

    public function test_the_period_filter_shows_the_applied_period_and_can_be_cleared(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);
        $user->givePermissionTo(Permission::findOrCreate('investors.*'));

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');

        $unfiltered = $this->actingAs($user)->get(route('investors.capital', [$this->firstInvestor, $deposit]));

        $unfiltered->assertOk();
        $unfiltered->assertSee('data-jdp', false);
        $unfiltered->assertDontSee(__('Filter active'));
        $unfiltered->assertDontSee(__('Clear filter'));

        $filtered = $this->actingAs($user)->get(route('investors.capital', [
            'investor' => $this->firstInvestor,
            'transaction' => $deposit,
            'start_date' => '2026/04/01',
            'end_date' => '2026/04/15',
        ]));

        $filtered->assertOk();
        $filtered->assertSee(__('Filter active'));
        $filtered->assertSee(__('Clear filter'));
        $filtered->assertSee(__('The figures below are calculated for the period :start to :end.', [
            'start' => convertToJalali(Carbon::parse('2026-04-01'), true),
            'end' => convertToJalali(Carbon::parse('2026-04-15'), true),
        ]));
    }

    public function test_the_capital_page_links_to_the_buy_invoice_list(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);
        $user->givePermissionTo(Permission::findOrCreate('investors.*'));
        $user->givePermissionTo(Permission::findOrCreate('invoices.index'));

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');

        $this->actingAs($user)
            ->get(route('investors.capital', [$this->firstInvestor, $deposit]))
            ->assertOk()
            ->assertSee(route('invoices.index', ['invoice_type' => 'buy']), false)
            ->assertSee(__('Record purchase for this investment'));
    }

    public function test_a_purchase_invoice_can_be_detached_from_its_investment(): void
    {
        $user = $this->actingAsInvestorUser(['investors-capital.*']);

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $invoice = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);

        $this->actingAs($user)
            ->delete(route('investors-capital.detach-invoice', [$this->firstInvestor, $deposit, $invoice]))
            ->assertRedirect(route('investors.capital', [$this->firstInvestor, $deposit]))
            ->assertSessionHas('investment_invoice_undo');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'investor_id' => $this->firstInvestor->id,
            'investor_capital_transaction_id' => null,
        ]);
    }

    public function test_a_detached_purchase_invoice_can_be_linked_again(): void
    {
        $user = $this->actingAsInvestorUser(['investors-capital.*']);

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $invoice = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);

        $this->actingAs($user)
            ->delete(route('investors-capital.detach-invoice', [$this->firstInvestor, $deposit, $invoice]))
            ->assertRedirect();

        $this->actingAs($user)
            ->patch(route('investors-capital.attach-invoice', [$this->firstInvestor, $deposit, $invoice]))
            ->assertRedirect(route('investors.capital', [$this->firstInvestor, $deposit]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'investor_capital_transaction_id' => $deposit->id,
        ]);
    }

    public function test_a_linked_purchase_invoice_cannot_be_linked_again(): void
    {
        $user = $this->actingAsInvestorUser(['investors-capital.*']);

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $invoice = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);

        $this->actingAs($user)
            ->patch(route('investors-capital.attach-invoice', [$this->firstInvestor, $deposit, $invoice]))
            ->assertRedirect(route('investors.capital', [$this->firstInvestor, $deposit]))
            ->assertSessionHas('warning');
    }

    public function test_a_purchase_invoice_can_be_deleted_from_its_investment_page(): void
    {
        $user = $this->actingAsInvestorUser(['investors-capital.*', 'invoices.destroy']);

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $invoice = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);

        $this->actingAs($user)
            ->delete(route('investors-capital.destroy-invoice', [$this->firstInvestor, $deposit, $invoice]))
            ->assertRedirect(route('investors.capital', [$this->firstInvestor, $deposit]));

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_a_purchase_invoice_of_another_investment_cannot_be_detached(): void
    {
        $user = $this->actingAsInvestorUser(['investors-capital.*']);

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $otherDeposit = $this->deposit($this->firstInvestor, 500, '2026-04-02');
        $invoice = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $otherDeposit->id);

        $this->actingAs($user)
            ->delete(route('investors-capital.detach-invoice', [$this->firstInvestor, $deposit, $invoice]))
            ->assertNotFound();
    }

    public function test_deleting_an_investment_with_purchase_invoices_needs_confirmation(): void
    {
        $user = $this->actingAsInvestorUser(['investors-capital.*']);

        $deposit = $this->deposit($this->firstInvestor, 1000, '2026-04-01');
        $invoice = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01', $deposit->id);

        $this->actingAs($user)
            ->delete(route('investors-capital.destroy', [$this->firstInvestor, $deposit]))
            ->assertRedirect(route('investors.show', $this->firstInvestor))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('investor_capital_transactions', ['id' => $deposit->id]);

        $this->actingAs($user)
            ->delete(route('investors-capital.destroy', [$this->firstInvestor, $deposit]).'?confirm=1')
            ->assertRedirect(route('investors.show', $this->firstInvestor))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('investor_capital_transactions', ['id' => $deposit->id]);
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'investor_capital_transaction_id' => null,
        ]);
    }

    public function test_another_investor_cannot_open_the_investment_page(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);
        $user->givePermissionTo(Permission::findOrCreate('investors.*'));

        $deposit = $this->deposit($this->secondInvestor, 1000, '2026-04-01');

        $this->actingAs($user)
            ->get(route('investors.capital', [$this->firstInvestor, $deposit]))
            ->assertNotFound();
    }

    public function test_a_sale_before_the_purchase_date_is_not_allocated(): void
    {
        $this->purchase($this->firstInvestor, 10, 100, '2026-04-20');

        $this->sell(5, 200, '2026-04-10');

        $summary = $this->summary($this->firstInvestor, '2026-04-01', '2026-04-30');

        $this->assertSame(0.0, $summary['totals']['sold_quantity']);
        $this->assertSame(10.0, $summary['totals']['remaining_quantity']);
        $this->assertEqualsWithDelta(0.0, $summary['totals']['profit_in_period'], 0.01);
    }

    public function test_a_sale_can_be_pinned_to_a_specific_purchase_lot_instead_of_fifo(): void
    {
        $first = $this->purchase($this->firstInvestor, 50, 100, '2026-04-01');
        $second = $this->purchase($this->secondInvestor, 20, 120, '2026-04-05');

        $pinnedItemId = (int) $second->items()->first()->id;

        // FIFO would consume the first investor's lot; the manual pin must override it.
        $this->sell(10, 200, '2026-04-10', $pinnedItemId);

        $secondSummary = $this->summary($this->secondInvestor, '2026-04-01', '2026-04-30');
        $firstSummary = $this->summary($this->firstInvestor, '2026-04-01', '2026-04-30');

        $this->assertSame(10.0, $secondSummary['totals']['sold_quantity']);
        $this->assertEqualsWithDelta(800.0, $secondSummary['totals']['profit_in_period'], 0.01);
        $this->assertSame(0.0, $firstSummary['totals']['sold_quantity']);
        $this->assertSame(0.0, $firstSummary['totals']['profit_in_period']);
    }

    public function test_editing_a_sale_can_still_see_the_lot_it_already_consumed(): void
    {
        $purchase = $this->purchase($this->firstInvestor, 5, 100, '2026-04-01');
        $purchaseItemId = (int) $purchase->items()->first()->id;

        $sale = $this->sell(5, 150, '2026-04-10', $purchaseItemId);
        $asOf = Carbon::parse('2026-04-10');

        $service = app(SalesProfitService::class);

        $this->assertFalse(
            $service->availableLots($asOf)->contains(fn (array $lot) => (int) $lot['id'] === $purchaseItemId)
        );

        // While editing the sale, its own allocation is ignored so the pinned lot stays selectable.
        $this->assertTrue(
            $service->availableLots($asOf, $sale->id)->contains(fn (array $lot) => (int) $lot['id'] === $purchaseItemId)
        );
    }

    public function test_realised_profit_is_grouped_by_the_purchase_invoice_that_funded_the_lot(): void
    {
        $first = $this->purchase($this->firstInvestor, 50, 100, '2026-04-01');
        $second = $this->purchase($this->secondInvestor, 20, 120, '2026-04-05');

        $this->sell(60, 200, '2026-04-10');

        $profit = app(SalesProfitService::class)->profitByPurchaseInvoice(
            Carbon::parse('2026-04-01')->startOfDay(),
            Carbon::parse('2026-04-30')->endOfDay()
        )->keyBy('purchase_invoice_id');

        $this->assertCount(2, $profit);

        $firstProfit = $profit->get($first->id);
        $this->assertSame(50.0, $firstProfit['quantity']);
        $this->assertEqualsWithDelta(5000.0, $firstProfit['profit'], 0.01);
        $this->assertSame($this->firstInvestor->id, $firstProfit['investor_id']);

        $secondProfit = $profit->get($second->id);
        $this->assertSame(10.0, $secondProfit['quantity']);
        $this->assertEqualsWithDelta(800.0, $secondProfit['profit'], 0.01);
        $this->assertSame($this->secondInvestor->id, $secondProfit['investor_id']);
    }

    public function test_profit_falls_back_to_the_sale_cost_snapshot_when_no_purchase_lot_exists(): void
    {
        $invoice = Invoice::create([
            'number' => ++$this->nextInvoiceNumber,
            'date' => '2026-04-10',
            'invoice_type' => InvoiceType::SELL,
            'status' => InvoiceStatus::APPROVED,
            'customer_id' => $this->customer->id,
            'subtraction' => 0,
            'vat' => 0,
            'amount' => 300,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'itemable_id' => $this->product->id,
            'itemable_type' => Product::class,
            'quantity' => 2,
            'unit_price' => 150,
            'discount' => 0,
            'vat' => 0,
            'amount' => 300,
            'cog_after' => 100,
        ]);

        $totals = app(SalesProfitService::class)->profitTotals(
            Carbon::parse('2026-04-01')->startOfDay(),
            Carbon::parse('2026-04-30')->endOfDay()
        );

        $this->assertEqualsWithDelta(300.0, $totals['sales_revenue'], 0.01);
        $this->assertEqualsWithDelta(200.0, $totals['cost_of_goods'], 0.01);
        $this->assertEqualsWithDelta(100.0, $totals['gross_profit'], 0.01);
    }

    /**
     * Create a user in the fiscal year with the given permissions.
     *
     * @param  array<int, string>  $permissions
     */
    private function actingAsInvestorUser(array $permissions): User
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);

        foreach (array_merge(['investors.*'], $permissions) as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission));
        }

        return $user;
    }

    private function deposit(Investor $investor, float $amount, string $date)
    {
        return $investor->capitalTransactions()->create([
            'type' => 'deposit',
            'amount' => $amount,
            'date' => $date,
        ]);
    }

    private function purchase(Investor $investor, float $quantity, float $unitPrice, string $date, ?int $capitalId = null): Invoice
    {
        $invoice = Invoice::create([
            'number' => ++$this->nextInvoiceNumber,
            'date' => $date,
            'invoice_type' => InvoiceType::BUY,
            'status' => InvoiceStatus::APPROVED,
            'customer_id' => $this->customer->id,
            'investor_id' => $investor->id,
            'investor_capital_transaction_id' => $capitalId,
            'subtraction' => 0,
            'vat' => 0,
            'amount' => $quantity * $unitPrice,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'itemable_id' => $this->product->id,
            'itemable_type' => Product::class,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount' => 0,
            'vat' => 0,
            'amount' => $quantity * $unitPrice,
            'cog_after' => $unitPrice,
        ]);

        return $invoice;
    }

    private function sell(float $quantity, float $unitPrice, string $date, ?int $purchaseInvoiceItemId = null): Invoice
    {
        $invoice = Invoice::create([
            'number' => ++$this->nextInvoiceNumber,
            'date' => $date,
            'invoice_type' => InvoiceType::SELL,
            'status' => InvoiceStatus::APPROVED,
            'customer_id' => $this->customer->id,
            'subtraction' => 0,
            'vat' => 0,
            'amount' => $quantity * $unitPrice,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'itemable_id' => $this->product->id,
            'itemable_type' => Product::class,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount' => 0,
            'vat' => 0,
            'amount' => $quantity * $unitPrice,
            'purchase_invoice_item_id' => $purchaseInvoiceItemId,
        ]);

        return $invoice;
    }

    private function summary(Investor $investor, string $start, string $end): array
    {
        return app(InvestorPortfolioService::class)->summary(
            $investor,
            Carbon::parse($start)->startOfDay(),
            Carbon::parse($end)->startOfDay()
        );
    }
}
