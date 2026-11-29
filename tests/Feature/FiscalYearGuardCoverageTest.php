<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFiscalYearOpen;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Guards the coverage itself: every write endpoint of the application must pass
 * through the closed-fiscal-year middleware, so a newly added financial route can
 * not silently bypass the boundary.
 */
class FiscalYearGuardCoverageTest extends TestCase
{
    /**
     * Endpoints that never mutate an existing fiscal year: authentication and
     * account settings, plus third-party debug/translation tooling.
     */
    private const EXEMPT_NAMES = [
        'login',
        'logout',
        'password.email',
        'password.update',
        'locale',
        'register.email',
        'verification.send',
        'verification.otp',
        'verification.verify',
        'impersonation.leave',
        'registered-user.company.store',
        'report',
        'users.verify',
        'update-global-configs',
        'permissions.store',
        'permissions.update',
        'permissions.destroy',
        'roles.store',
        'roles.update',
        'roles.destroy',
        'api-tokens.destroy',
        'api-tokens.store',
    ];

    private const EXEMPT_URI_PREFIXES = ['_debugbar', '_ignition', '_native', 'translations'];

    /** Unnamed authentication endpoints. */
    private const EXEMPT_URIS = ['login'];

    public function test_every_write_route_is_guarded_by_the_fiscal_year_boundary(): void
    {
        $unguarded = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! $this->isWriteRoute($route) || $this->isExempt($route)) {
                continue;
            }

            if (! $this->isGuarded($route)) {
                $unguarded[] = ($route->getName() ?? $route->uri()).' ['.$route->uri().']';
            }
        }

        $this->assertSame([], $unguarded, "These write routes bypass the fiscal-year guard:\n".implode("\n", $unguarded));
    }

    /**
     * Route middleware may be reported as the group alias ("fiscal-year-open") or as
     * the resolved class, depending on when the list is gathered.
     */
    private function isGuarded(RoutingRoute $route): bool
    {
        $middleware = $route->middleware();

        return in_array('fiscal-year-open', $middleware, true)
            || in_array(EnsureFiscalYearOpen::class, $middleware, true);
    }

    private function isWriteRoute(RoutingRoute $route): bool
    {
        return (bool) array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']);
    }

    private function isExempt(RoutingRoute $route): bool
    {
        $uri = ltrim($route->uri(), '/');

        foreach (self::EXEMPT_URI_PREFIXES as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                return true;
            }
        }

        if (in_array($uri, self::EXEMPT_URIS, true)) {
            return true;
        }

        return in_array($route->getName(), self::EXEMPT_NAMES, true);
    }
}
