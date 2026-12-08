<?php

namespace Tests\Feature;

use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\ProfitSettlement;
use App\Models\ProfitSettlementPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProfitSettlementPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected int $fiscalYearId;

    protected User $user;

    protected ProfitSettlement $settlement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->setLocale('en');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->fiscalYearId = FiscalYear::factory()->create(['year' => 1405])->id;
        config(['active-fiscal-year-id' => $this->fiscalYearId]);
        Cache::forever('active_fiscal_year_id', $this->fiscalYearId);
        $this->withCookies(['active-fiscal-year-id' => $this->fiscalYearId]);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(Permission::firstOrCreate(['name' => 'profit-settlements.*']));

        $this->settlement = ProfitSettlement::create([
            'fiscal_year_id' => $this->fiscalYearId,
            'week_start' => '2026-11-28',
            'week_end' => '2026-12-04',
            'sales_revenue' => 1000000,
            'sales_cost' => 600000,
            'gross_profit' => 400000,
            'team_percent' => 50,
            'team_share' => 200000,
            'investor_share' => 200000,
            'vat_percent' => 10,
            'team_vat' => 20000,
            'investor_vat' => 20000,
            'status' => 'confirmed',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'party' => 'team',
            'amount' => '200000',
            'reference' => 'MB-445566',
            'paid_date' => convertToJalali(Carbon::parse('2026-12-08')),
            'paid_time' => '14:35',
            'source_account_name' => 'Amir Account',
            'source_account_number' => '6037-9911-0000-1234',
            'destination_account_name' => 'Team Account',
            'destination_account_number' => 'IR120570000000000000000001',
        ], $overrides);
    }

    public function test_it_records_a_team_deposit_with_all_transfer_details(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('profit-settlements.deposit', $this->settlement), $this->payload());

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $payment = ProfitSettlementPayment::query()->sole();

        $this->assertSame($this->settlement->id, (int) $payment->profit_settlement_id);
        $this->assertSame($this->fiscalYearId, (int) $payment->fiscal_year_id);
        $this->assertSame('team', $payment->party);
        $this->assertNull($payment->investor_id);
        $this->assertSame('200000.00', $payment->amount);
        $this->assertSame('MB-445566', $payment->reference);
        $this->assertSame('2026-12-08 14:35', $payment->paid_at->format('Y-m-d H:i'));
        $this->assertSame('Amir Account', $payment->source_account_name);
        $this->assertSame('6037-9911-0000-1234', $payment->source_account_number);
        $this->assertSame('Team Account', $payment->destination_account_name);
        $this->assertSame('IR120570000000000000000001', $payment->destination_account_number);
        $this->assertSame($this->user->id, (int) $payment->created_by);
    }

    public function test_investor_deposit_requires_an_investor_of_the_settlement_year(): void
    {
        $investor = Investor::create([
            'name' => 'First Investor',
            'share_percent' => 100,
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->post(route('profit-settlements.deposit', $this->settlement), $this->payload(['party' => 'investor']))
            ->assertSessionHasErrors('investor_id');

        $this->actingAs($this->user)
            ->post(route('profit-settlements.deposit', $this->settlement), $this->payload([
                'party' => 'investor',
                'investor_id' => $investor->id,
            ]))
            ->assertSessionHasNoErrors();

        $payment = ProfitSettlementPayment::query()->sole();

        $this->assertSame('investor', $payment->party);
        $this->assertSame($investor->id, (int) $payment->investor_id);
    }

    public function test_deposit_requires_amount_reference_and_both_account_sides(): void
    {
        $this->actingAs($this->user)
            ->post(route('profit-settlements.deposit', $this->settlement), [
                'party' => 'team',
                'amount' => '0',
                'paid_date' => convertToJalali(Carbon::parse('2026-12-08')),
                'paid_time' => '14:35',
            ])
            ->assertSessionHasErrors([
                'amount',
                'reference',
                'source_account_name',
                'source_account_number',
                'destination_account_name',
                'destination_account_number',
            ]);

        $this->assertSame(0, ProfitSettlementPayment::query()->count());
    }

    public function test_settlement_page_lists_the_recorded_deposit(): void
    {
        $this->settlement->payments()->create([
            'fiscal_year_id' => $this->fiscalYearId,
            'party' => 'team',
            'amount' => 220000,
            'reference' => 'MB-445566',
            'paid_at' => '2026-12-08 14:35:00',
            'source_account_name' => 'Amir Account',
            'source_account_number' => '6037-9911-0000-1234',
            'destination_account_name' => 'Team Account',
            'destination_account_number' => 'IR120570000000000000000001',
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('profit-settlements.show', $this->settlement));

        $response->assertStatus(200);
        $response->assertSee('MB-445566');
        $response->assertSee('Amir Account');
        $response->assertSee('6037-9911-0000-1234');
        $response->assertSee('Team Account');
        $response->assertSee('IR120570000000000000000001');
        $response->assertViewHas('paidTotal', 220000.0);
        $response->assertViewHas('remainingTotal', 220000.0);
    }
}
