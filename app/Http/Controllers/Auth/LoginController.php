<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Investor;
use App\Models\User;
use App\Services\InvestorAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $this->normalizeEmail($request);

        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $remember = $request->boolean('remember');
        $identifier = (string) $validated['email'];
        $password = (string) $validated['password'];
        $mobile = InvestorAccountService::normalizeMobile($identifier);

        $authenticated = Auth::attempt(['email' => $identifier, 'password' => $password], $remember);

        if (! $authenticated && $mobile !== '') {
            $this->ensureInvestorAccount($mobile);

            $mobilePassword = InvestorAccountService::normalizeMobile($password);

            $authenticated = Auth::attempt([
                'mobile' => $mobile,
                'password' => $mobilePassword !== '' ? $mobilePassword : $password,
            ], $remember);
        }

        if (! $authenticated) {
            return back()->withErrors([
                'email' => __('The provided credentials do not match our records.'),
            ])->onlyInput('email', 'remember');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if (config('app.email_verification') && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')->with('error', __('Please verify your account before continuing.'));
        }

        if ($user->isInvestor()) {
            return redirect()->intended(route('investor-portal.dashboard'));
        }

        if ($user->fiscalYears()->exists()) {
            return redirect()->intended(route('home'));
        }

        if ($user->can('access-super-admin-panel')) {
            return redirect()->intended(route('management.dashboard'));
        }

        return redirect()->route('registered-user.company.create');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate(); // Optional: Invalidate session for added security
        $request->session()->regenerateToken(); // Optional: Regenerate session token for CSRF protection

        return redirect('/login');
    }

    /**
     * Investors that existed before the portal was added get their login
     * account on the first login attempt with their mobile number.
     */
    private function ensureInvestorAccount(string $mobile): void
    {
        if (User::query()->where('mobile', $mobile)->exists()) {
            return;
        }

        $investor = Investor::withoutGlobalScopes()
            ->whereNotNull('phone')
            ->get()
            ->first(fn (Investor $item) => InvestorAccountService::normalizeMobile($item->phone) === $mobile);

        if ($investor) {
            app(InvestorAccountService::class)->sync($investor);
        }
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => strtolower(trim($request->input('email'))),
            ]);
        }
    }
}
