<?php

namespace Tests\Feature;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\FiscalYear;
use App\Models\ProductGroup;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InvoiceService;
use Cookie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\Helpers\InvoiceTestHelper;
use Tests\Helpers\SeederHelper;
use Tests\TestCase;

class BuyInvoiceFromSellInvoiceTest extends TestCase
{
    use InvoiceTestHelper, RefreshDatabase, SeederHelper;

    protected User $user;

    protected Customer $customer;

    protected int $fiscalYearId;

    protected int $nextInvoiceNumber = 8000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fiscalYearId = FiscalYear::factory()->create(['year' => 1405])->id;

        Cache::forever('active_fiscal_year_id', $this->fiscalYearId);
        Cookie::queue('active-fiscal-year-id', (string) $this->fiscalYearId);
        $_COOKIE['active-fiscal-year-id'] = (string) $this->fiscalYearId;

        $this->user = User::factory()->create();
        $this->user->givePermissionTo([
            Permission::firstOrCreate(['name' => 'invoices.index']),
            Permission::firstOrCreate(['name' => 'invoices.create']),
            Permission::firstOrCreate(['name' => 'invoices.show']),
            Permission::firstOrCreate(['name' => 'invoices.conflicts']),
        ]);

        $this->actingAs($this->user);

        $this->importSubjects($this->fiscalYearId);
        $this->importConfigs($this->fiscalYearId);

        ProductGroup::factory()->withSubjects()->create(['name' => 'عمومی', 'vat' => 10, 'fiscal_year_id' => $this->fiscalYearId]);
        $customerGroup = CustomerGroup::factory()->withSubject()->create(['fiscal_year_id' => $this->fiscalYearId]);
        $this->customer = Customer::factory()->withGroup($customerGroup)->withSubject()->create(['fiscal_year_id' => $this->fiscalYearId]);
    }

    public function test_sell_invoice_page_links_to_a_prefilled_buy_invoice(): void
    {
        $product = $this->createProduct();
        $sell = $this->sell([$this->productItem($product, 2, 180)], false, 8001, '2026-07-10')['invoice'];

        $this->get(route('invoices.show', $sell))
            ->assertOk()
            ->assertSee(route('invoices.create', ['invoice_type' => 'buy', 'from_sell_invoice' => $sell->id]))
            ->assertSee(__('Create buy invoice'));
    }

    public function test_buy_invoice_form_is_prefilled_from_the_sell_invoice(): void
    {
        $product = $this->createProduct();
        $sell = $this->sell([$this->productItem($product, 2, 180)], false, 8002, '2026-07-10')['invoice'];

        $response = $this->get(route('invoices.create', ['invoice_type' => 'buy', 'from_sell_invoice' => $sell->id]))
            ->assertOk();

        $response->assertSee('"product_id":'.$product->id, false);
        $response->assertSee('"quantity":2', false);
        $response->assertSee('name="warehouse_id"', false);
    }

    public function test_buy_transactions_are_built_from_the_sell_invoice_products(): void
    {
        $product = $this->createProduct();
        $sell = $this->sell([$this->productItem($product, 3, 180)], false, 8003, '2026-07-10')['invoice'];

        $transactions = InvoiceService::prepareBuyTransactionsFromSellInvoice($sell);

        $this->assertCount(1, $transactions->where('product_id', $product->id));
        $this->assertSame(3.0, $transactions->firstWhere('product_id', $product->id)['quantity']);
    }

    public function test_prefilled_buy_transactions_fall_back_to_the_purchase_price(): void
    {
        $product = $this->createProduct(['average_cost' => 0, 'purchase_price' => 450]);
        $sell = $this->sell([$this->productItem($product, 2, 180)], false, 8010, '2026-07-10')['invoice'];

        $transaction = InvoiceService::prepareBuyTransactionsFromSellInvoice($sell->fresh())
            ->firstWhere('product_id', $product->id);

        $this->assertSame(450.0, (float) $transaction['unit']);
    }

    public function test_buy_invoice_lines_must_carry_a_price(): void
    {
        $product = $this->createProduct();
        $warehouse = Warehouse::withoutGlobalScopes()->firstOrFail();

        $request = StoreInvoiceRequest::create('/invoices', 'POST', [
            'title' => 'Buy invoice',
            'date' => convertToJalali(now(), true),
            'invoice_type' => 'buy',
            'customer_id' => $this->customer->id,
            'document_number' => 9001,
            'invoice_number' => 9001,
            'warehouse_id' => $warehouse->id,
            'transactions' => [[
                'item_id' => 'product-'.$product->id,
                'quantity' => 1,
                'unit' => 0,
                'total' => 0,
                'discount' => 0,
                'vat' => 0,
            ]],
        ]);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));

        try {
            $request->validateResolved();
            $this->fail('A buy invoice line without a price was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('transactions.0.unit', $exception->errors());
        }
    }

    public function test_conflicts_page_links_to_a_prefilled_buy_invoice(): void
    {
        $product = $this->createProduct();
        $sell = $this->sell([$this->productItem($product, 2, 180)], false, 8006, '2026-07-10')['invoice'];

        $this->get(route('invoices.conflicts', $sell))
            ->assertOk()
            ->assertSee(route('invoices.create', ['invoice_type' => 'buy', 'from_sell_invoice' => $sell->id]))
            ->assertSee(__('Create buy invoice'));
    }

    public function test_conflicts_page_hides_the_buy_invoice_link_for_other_conflicts(): void
    {
        $product = $this->createProduct();
        $this->buy([$this->productItem($product, 5, 100)], true, 8007, '2026-07-09');
        $sell = $this->sell([$this->productItem($product, 2, 180)], false, 8008, '2026-07-10')['invoice'];
        $this->sell([$this->productItem($product, 1, 180)], true, 8009, '2026-07-11');

        $this->get(route('invoices.conflicts', $sell))
            ->assertOk()
            ->assertDontSee(route('invoices.create', ['invoice_type' => 'buy', 'from_sell_invoice' => $sell->id]));
    }

    public function test_approved_sell_invoice_does_not_offer_a_buy_invoice(): void
    {
        $product = $this->createProduct();
        $buy = $this->buy([$this->productItem($product, 5, 100)], true, 8004, '2026-07-09')['invoice'];
        $sell = $this->sell([$this->productItem($product, 2, 180)], true, 8005, '2026-07-10')['invoice'];

        $this->get(route('invoices.show', $sell))
            ->assertOk()
            ->assertDontSee(route('invoices.create', ['invoice_type' => 'buy', 'from_sell_invoice' => $sell->id]));
    }
}
