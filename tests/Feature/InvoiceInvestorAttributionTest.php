<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceInvestorAttributionTest extends TestCase
{
    use RefreshDatabase;

    private FiscalYear $fiscalYear;

    private Customer $customer;

    private Investor $firstInvestor;

    private Investor $secondInvestor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fiscalYear = FiscalYear::factory()->create();
        config(['active-fiscal-year-id' => $this->fiscalYear->id]);

        User::factory()->create();

        $customerGroup = CustomerGroup::factory()->withSubject()->create([
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        $this->customer = Customer::factory()->withGroup($customerGroup)->withSubject()->create([
            'name' => 'Test Customer',
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);

        $this->firstInvestor = Investor::query()->create(['name' => 'First investor']);
        $this->secondInvestor = Investor::query()->create(['name' => 'Second investor']);
    }

    public function test_editing_a_purchase_invoice_can_move_it_to_another_investor_and_capital(): void
    {
        $firstCapital = $this->deposit($this->firstInvestor, 1000);
        $secondCapital = $this->deposit($this->secondInvestor, 2000);

        $invoice = $this->purchaseInvoice([
            'investor_id' => $this->firstInvestor->id,
            'investor_capital_transaction_id' => $firstCapital->id,
        ]);

        InvoiceService::updateInvoice($invoice->id, $this->editData($invoice, [
            'investor_id' => $this->secondInvestor->id,
            'investor_capital_transaction_id' => $secondCapital->id,
        ]));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'investor_id' => $this->secondInvestor->id,
            'investor_capital_transaction_id' => $secondCapital->id,
        ]);
    }

    public function test_editing_a_purchase_invoice_can_clear_its_investor_attribution(): void
    {
        $capital = $this->deposit($this->firstInvestor, 1000);

        $invoice = $this->purchaseInvoice([
            'investor_id' => $this->firstInvestor->id,
            'investor_capital_transaction_id' => $capital->id,
        ]);

        InvoiceService::updateInvoice($invoice->id, $this->editData($invoice, [
            'investor_id' => null,
            'investor_capital_transaction_id' => null,
        ]));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'investor_id' => null,
            'investor_capital_transaction_id' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function purchaseInvoice(array $attributes = []): Invoice
    {
        return Invoice::query()->create([
            'number' => 1001,
            'date' => '2026-02-04',
            'creator_id' => User::query()->value('id'),
            'customer_id' => $this->customer->id,
            'invoice_type' => InvoiceType::BUY,
            'status' => InvoiceStatus::UNAPPROVED,
            'subtraction' => 0,
            'vat' => 0,
            'amount' => 0,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function editData(Invoice $invoice, array $overrides = []): array
    {
        return [
            'title' => 'Edited purchase',
            'date' => '2026-02-10',
            'invoice_type' => InvoiceType::BUY,
            'number' => $invoice->number,
            'customer_id' => $this->customer->id,
            'warehouse_id' => null,
            'subtraction' => 0,
            ...$overrides,
        ];
    }

    private function deposit(Investor $investor, float $amount): InvestorCapitalTransaction
    {
        return $investor->capitalTransactions()->create([
            'type' => 'deposit',
            'amount' => $amount,
            'date' => '2026-02-01',
        ]);
    }
}
