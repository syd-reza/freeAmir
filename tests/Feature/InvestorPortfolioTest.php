<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\InvestorPurchase;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\User;
use App\Services\InvestorPortfolioService;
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

    public function test_the_investor_page_shows_the_portfolio_with_a_period_filter(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYearId);
        $user->givePermissionTo(Permission::findOrCreate('investors.*'));

        $this->purchase($this->firstInvestor, 5, 100, '2026-04-01');
        $this->sell(2, 150, '2026-04-10');

        $response = $this->actingAs($user)->get(route('investors.show', [
            'investor' => $this->firstInvestor,
            'start_date' => '1405/01/01',
            'end_date' => '1405/12/29',
        ]));

        $response->assertOk();
        $response->assertSee(__('Purchased products and sales status'));
        $response->assertSee(__('Profit in period'));
        $this->assertEqualsWithDelta(100.0, $this->summary($this->firstInvestor, '2026-04-01', '2026-04-30')['totals']['profit_in_period'], 0.01);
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

    private function purchase(Investor $investor, float $quantity, float $unitPrice, string $date): InvestorPurchase
    {
        return $investor->purchases()->create([
            'product_id' => $this->product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'date' => $date,
        ]);
    }

    private function sell(float $quantity, float $unitPrice, string $date): Invoice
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
        ]);

        return $invoice;
    }

    private function summary(Investor $investor, string $start, string $end): array
    {
        return (new InvestorPortfolioService)->summary(
            $investor,
            Carbon::parse($start)->startOfDay(),
            Carbon::parse($end)->startOfDay()
        );
    }
}
