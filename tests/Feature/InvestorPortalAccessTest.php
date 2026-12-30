<?php

namespace Tests\Feature;

use App\Models\FiscalYear;
use App\Models\Investor;
use App\Models\User;
use App\Services\InvestorAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class InvestorPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    private FiscalYear $fiscalYear;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->setLocale('en');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->fiscalYear = FiscalYear::factory()->create(['year' => 1405]);
        config(['active-fiscal-year-id' => $this->fiscalYear->id]);
        Cache::forever('active_fiscal_year_id', $this->fiscalYear->id);
    }

    public function test_creating_an_investor_with_a_phone_creates_a_linked_login_account(): void
    {
        $investor = Investor::create([
            'name' => 'Portal Investor',
            'phone' => '09121234567',
            'share_percent' => 50,
            'is_active' => true,
        ]);

        $user = app(InvestorAccountService::class)->sync($investor);

        $this->assertNotNull($user);
        $this->assertSame('09121234567', $user->mobile);
        $this->assertSame($user->id, (int) $investor->fresh()->user_id);
        $this->assertTrue($user->hasRole(__('Investor')));
        $this->assertTrue($user->can('investor-portal.dashboard'));
        $this->assertTrue($user->fiscalYears()->whereKey($this->fiscalYear->id)->exists());
    }

    public function test_investor_can_login_with_mobile_as_username_and_password(): void
    {
        $investor = $this->makeInvestor();

        $response = $this->post(route('login'), [
            'email' => '09121234567',
            'password' => '09121234567',
        ]);

        $response->assertRedirect(route('investor-portal.dashboard'));
        $this->assertAuthenticatedAs($investor->user);

        $this->get(route('investor-portal.dashboard'))
            ->assertOk()
            ->assertSee(__('My investments'))
            ->assertSee('Portal Investor');
    }

    public function test_existing_investor_gets_an_account_on_first_mobile_login(): void
    {
        $investor = Investor::create([
            'name' => 'Existing Investor',
            'phone' => '09120000000',
            'share_percent' => 50,
            'is_active' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => '09120000000',
            'password' => '09120000000',
        ]);

        $response->assertRedirect(route('investor-portal.dashboard'));
        $this->assertNotNull($investor->fresh()->user_id);
        $this->assertAuthenticated();
    }

    public function test_investor_only_sees_their_own_investment_details(): void
    {
        $investor = $this->makeInvestor();
        $deposit = $investor->capitalTransactions()->create([
            'type' => 'deposit',
            'amount' => 1000,
            'date' => '2026-04-01',
        ]);

        $other = Investor::create(['name' => 'Other Investor', 'share_percent' => 50, 'is_active' => true]);
        $otherDeposit = $other->capitalTransactions()->create([
            'type' => 'deposit',
            'amount' => 500,
            'date' => '2026-04-01',
        ]);

        $this->actingAs($investor->user)
            ->get(route('investor-portal.capital', $deposit))
            ->assertOk()
            ->assertSee(__('Investment details'))
            ->assertDontSee(__('Record purchase for this investment'));

        $this->actingAs($investor->user)
            ->get(route('investor-portal.capital', $otherDeposit))
            ->assertNotFound();
    }

    public function test_non_investor_cannot_access_the_investor_portal(): void
    {
        $user = User::factory()->create();
        $user->fiscalYears()->attach($this->fiscalYear);

        $this->actingAs($user)->get(route('investor-portal.dashboard'))->assertForbidden();
    }

    public function test_login_page_has_no_signup_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('register'), false)
            ->assertDontSee(__('Sign up'));
    }

    private function makeInvestor(): Investor
    {
        $investor = Investor::create([
            'name' => 'Portal Investor',
            'phone' => '09121234567',
            'share_percent' => 50,
            'is_active' => true,
        ]);

        app(InvestorAccountService::class)->sync($investor);

        return $investor->fresh(['user']);
    }
}
