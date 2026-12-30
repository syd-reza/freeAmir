<?php

namespace App\Http\Middleware;

use App\Models\Investor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInvestor
{
    /**
     * Allow only users that are linked to an investor record.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! $user
            || ! $user->can('investor-portal.dashboard')
            || ! Investor::withoutGlobalScopes()->where('user_id', $user->id)->exists()
        ) {
            abort(403, __('Access denied. You must be registered as an investor to access this view.'));
        }

        return $next($request);
    }
}
