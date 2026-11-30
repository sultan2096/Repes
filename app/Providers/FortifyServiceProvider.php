<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\Invitation;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::registerView(function () {
            $token = request('token', '');

            return view('auth.register', [
                'token' => $token,
                'invitation' => Invitation::findValid($token),
            ]);
        });

        Fortify::authenticateUsing(function (Request $request) {
            $email = Str::lower((string) $request->input(Fortify::username()));
            $user = User::where('email', $email)->first();

            if ($user?->isLocked()) {
                AuditLogger::record('auth.login_rejected_locked', $user, [], $user->id);

                throw ValidationException::withMessages([
                    Fortify::username() => 'Ce compte est temporairement bloqué. Réessayez dans quelques minutes.',
                ]);
            }

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                if ($user) {
                    $user->failed_login_attempts++;

                    if ($user->failed_login_attempts >= config('repes.lockout.max_attempts')) {
                        $user->locked_until = now()->addMinutes(config('repes.lockout.minutes'));
                        $user->failed_login_attempts = 0;
                        AuditLogger::record('auth.account_locked', $user, ['minutes' => config('repes.lockout.minutes')], $user->id);
                    }

                    $user->save();
                    AuditLogger::record('auth.login_failed', $user, [], $user->id);
                } else {
                    AuditLogger::record('auth.login_failed_unknown_email', null, ['email' => $email]);
                }

                return null;
            }

            if (! $user->active) {
                AuditLogger::record('auth.login_rejected_inactive', $user, [], $user->id);

                return null;
            }

            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(20)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
