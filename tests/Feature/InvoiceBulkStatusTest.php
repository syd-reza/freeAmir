<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\FiscalYear;
use App\Models\ProductGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Helpers\InvoiceTestHelper;
use Tests\Helpers\SeederHelper;
use Tests\TestCase;

class InvoiceBulkStatusTest extends TestCase
{
    use InvoiceTestHelper, RefreshDatabase, SeederHelper;

    protected User $user;

    protected Customer $customer;

    protected int $fiscalYearId;

    protected int $nextInvoiceNumber = 7000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->setLocale('en');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->fiscalYearId = FiscalYear::factory()->create(['year' => 1405])->id;
        config(['active-fiscal-year-id' => $this->fiscalYearId]);
        Cache::forever('active_fiscal_year_id', $this->fiscalYearId);
        $this->withCookies(['active-fiscal-year-id' => (string) $this->fiscalYearId]);

        $this->user = User::factory()->create();
        $this->user->fiscalYears()->attach($this->fiscalYearId);
        foreach (['invoices.index', 'invoices.show', 'invoices.change-status', 'invoices.approve', 'invoices.bulk-status'] as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission));
        }

        $this->actingAs($this->user);
        $this->importSubjects($this->fiscalYearId);
        $this->importConfigs($this->fiscalYearId);
        ProductGroup::factory()->withSubjects()->create(['fiscal_year_id' => $this->fiscalYearId]);
        $group = CustomerGroup::factory()->withSubject()->create(['fiscal_year_id' => $this->fiscalYearId]);
        $this->customer = Customer::factory()->withGroup($group)->withSubject()->create(['fiscal_year_id' => $this->fiscalYearId]);
    }

    public function test_bulk_approve_changes_only_the_selected_buy_invoices(): void
    {
        $product = $this->createProduct(['quantity' => 0]);
        $first = $this->buy([$this->productItem($product, 5, 100)], false)['invoice'];
        $second = $this->buy([$this->productItem($product, 3, 100)], false)['invoice'];
        $third = $this->buy([$this->productItem($product, 2, 100)], false)['invoice'];

        $this->assertSame(InvoiceStatus::PENDING, $first->status);

        $this->post(route('invoices.bulk-status'), [
            'command' => 'selected:approve',
            'ids' => [$first->id, $second->id],
        ])->assertRedirect()->assertSessionHas('success', 'Invoices updated: 2.');

        $this->assertSame(InvoiceStatus::APPROVED, $first->fresh()->status);
        $this->assertNotNull($first->fresh()->document_id);
        $this->assertSame(InvoiceStatus::APPROVED, $second->fresh()->status);
        $this->assertNotNull($second->fresh()->document_id);
        $this->assertSame(InvoiceStatus::PENDING, $third->fresh()->status);
        $this->assertNull($third->fresh()->document_id);
    }

    public function test_bulk_unapprove_all_applies_the_current_list_filter(): void
    {
        $product = $this->createProduct(['quantity' => 0]);
        $first = $this->buy([$this->productItem($product, 5, 100)])['invoice'];
        $second = $this->buy([$this->productItem($product, 4, 100)])['invoice'];

        $this->post(route('invoices.bulk-status', ['invoice_type' => 'buy', 'number' => $second->number]), [
            'command' => 'filtered:unapprove',
        ])->assertRedirect()->assertSessionHas('success', 'Invoices updated: 1.');

        $this->assertSame(InvoiceStatus::UNAPPROVED, $second->fresh()->status);
        $this->assertNull($second->fresh()->document_id);
        $this->assertSame(InvoiceStatus::APPROVED, $first->fresh()->status);
        $this->assertNotNull($first->fresh()->document_id);
    }

    public function test_bulk_action_requires_a_selection_and_a_known_command(): void
    {
        $this->post(route('invoices.bulk-status'), [
            'command' => 'selected:approve',
        ])->assertSessionHas('error', 'Select at least one invoice.');

        $this->post(route('invoices.bulk-status'), [
            'command' => 'selected:cancel',
        ])->assertSessionHasErrors('command');
    }

    public function test_buy_invoice_list_renders_the_bulk_action_form(): void
    {
        $product = $this->createProduct(['quantity' => 0]);
        $invoice = $this->buy([$this->productItem($product, 5, 100)], false)['invoice'];

        $this->get(route('invoices.index', ['invoice_type' => 'buy']))
            ->assertOk()
            ->assertSee('invoices-bulk-form', false)
            ->assertSee('selected:approve', false)
            ->assertSee('filtered:approve', false)
            ->assertSee('name="ids[]" value="'.$invoice->id.'"', false);
    }
}
