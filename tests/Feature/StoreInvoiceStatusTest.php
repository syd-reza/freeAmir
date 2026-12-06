<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Http\Middleware\CheckPermission;
use App\Models\FiscalYear;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WebsiteOrder;
use App\Services\WooCommerceStoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreInvoiceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_completed_orders_are_invoiced(): void
    {
        $year = FiscalYear::factory()->create();
        config(['active-fiscal-year-id' => $year->id]);
        $user = User::factory()->create();
        $user->fiscalYears()->attach($year);
        $this->actingAs($user)->withCookies(['active-fiscal-year-id' => (string) $year->id]);
        $this->withoutMiddleware(CheckPermission::class);
        Warehouse::create(['fiscal_year_id' => $year->id, 'name' => 'Central Warehouse', 'code' => 'CENTRAL']);

        $completed = $this->order('completed', '910001');
        $processing = $this->order('processing', '910002');

        $this->assertSame([$completed->id], WebsiteOrder::query()->invoiceable()->pluck('id')->all());

        $summary = app(WooCommerceStoreService::class)->syncInvoices();

        $this->assertSame(1, $summary['total'], 'only the completed order should be inspected');

        $this->get(route('website-orders.index', ['invoice' => 'pending']))
            ->assertOk()
            ->assertSee('#'.localizeNumber($completed->number), false)
            ->assertDontSee('#'.localizeNumber($processing->number), false);
    }

    public function test_invoiced_orders_card_counts_orders_without_purchase_invoice(): void
    {
        $year = FiscalYear::factory()->create();
        config(['active-fiscal-year-id' => $year->id]);
        $user = User::factory()->create();
        $user->fiscalYears()->attach($year);
        $this->actingAs($user)->withCookies(['active-fiscal-year-id' => (string) $year->id]);
        $this->withoutMiddleware(CheckPermission::class);
        Warehouse::create(['fiscal_year_id' => $year->id, 'name' => 'Central Warehouse', 'code' => 'CENTRAL']);

        $withPurchase = Invoice::factory()->create([
            'invoice_type' => InvoiceType::SELL,
            'status' => InvoiceStatus::UNAPPROVED,
        ]);
        $withoutPurchase = Invoice::factory()->create([
            'invoice_type' => InvoiceType::SELL,
            'status' => InvoiceStatus::UNAPPROVED,
        ]);

        // One invoiced order has its sale lines tied to a purchase invoice, the
        // other one does not; the third order has no sell invoice at all.
        $purchaseItemId = $withoutPurchase->items()->value('id');
        $withPurchase->items()->each(function (InvoiceItem $item) use ($purchaseItemId): void {
            $item->update(['purchase_invoice_item_id' => $purchaseItemId]);
        });

        $this->order('completed', '920001')->update(['invoice_id' => $withPurchase->id]);
        $this->order('completed', '920002')->update(['invoice_id' => $withoutPurchase->id]);
        $this->order('completed', '920003');

        $this->get(route('website-orders.index'))
            ->assertOk()
            ->assertSee(formatNumber(50).'%', false);
    }

    private function order(string $status, string $number): WebsiteOrder
    {
        static $websiteId = 200;

        return WebsiteOrder::query()->create([
            'website_id' => ++$websiteId,
            'number' => $number,
            'status' => $status,
            'total' => 100000,
            'item_count' => 1,
            'billing_name' => 'test',
            'date_created' => now(),
        ]);
    }
}
