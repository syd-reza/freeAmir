<?php

namespace App\Services;

use App\Models\Investor;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InvestorAccountService
{
    /**
     * Convert a mobile number to the canonical 09xxxxxxxxx form.
     */
    public static function normalizeMobile(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', toEnglish((string) $value)) ?? '';

        if (str_starts_with($digits, '0098')) {
            $digits = '0'.substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    /**
     * Create or reuse a login account for the investor. The mobile number is
     * both the username and the initial password until a real login flow exists.
     */
    public function sync(Investor $investor): ?User
    {
        $mobile = self::normalizeMobile($investor->phone);

        if ($mobile === '') {
            return null;
        }

        $user = ($investor->user_id ? User::find($investor->user_id) : null)
            ?? User::query()->where('mobile', $mobile)->first();

        if (! $user) {
            $user = new User;
            $user->email = $this->syntheticEmail($mobile);
            $user->password = Hash::make($mobile);
            $user->email_verified_at = now();
        } elseif ($user->mobile !== $mobile) {
            $user->password = Hash::make($mobile);
            $user->email_verified_at ??= now();
        }

        $user->name = $investor->name;
        $user->mobile = $mobile;
        $user->save();

        $role = Role::firstOrCreate(['name' => __('Investor'), 'guard_name' => 'web']);
        $permission = Permission::firstOrCreate(['name' => 'investor-portal.*', 'guard_name' => 'web']);

        if (! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        $user->fiscalYears()->syncWithoutDetaching([$investor->fiscal_year_id]);

        if ((int) $investor->user_id !== (int) $user->id) {
            $investor->user_id = $user->id;
            $investor->saveQuietly();
        }

        return $user;
    }

    /**
     * Remove the login account when no investor record uses it anymore.
     */
    public function deleteUnusedAccount(Investor $investor): void
    {
        $user = $investor->user_id ? User::find($investor->user_id) : null;

        if (! $user || ! $user->hasRole(__('Investor'))) {
            return;
        }

        if (Investor::withoutGlobalScopes()->where('user_id', $user->id)->exists()) {
            return;
        }

        $user->delete();
    }

    private function syntheticEmail(string $mobile): string
    {
        return 'investor-'.$mobile.'@investors.local';
    }
}
