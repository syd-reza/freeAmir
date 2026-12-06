<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckPermission;
use App\Models\FiscalYear;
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
