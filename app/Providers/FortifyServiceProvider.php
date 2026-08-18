<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(function () {
            $users = User::query()
                ->orderBy('name')
                ->get()
                ->filter(fn (User $user) => $user->canUsePosCounter())
                ->values();

            if ($users->isEmpty()) {
                $users = User::query()->orderBy('name')->limit(12)->get();
            }

            return view('auth.login', [
                'posUsers' => $users->take(12),
            ]);
        });

        Fortify::authenticateUsing(function (Request $request) {
            $login = trim((string) $request->input(Fortify::username(), ''));
            $password = (string) $request->input('password', '');
            if ($login === '' || $password === '') {
                return null;
            }

            $user = User::query()->where('email', $login)->first();
            if (!$user && Schema::hasColumn('users', 'username')) {
                $loginLower = function_exists('mb_strtolower')
                    ? mb_strtolower($login, 'UTF-8')
                    : strtolower($login);
                $user = User::query()
                    ->whereRaw('LOWER(username) = ?', [$loginLower])
                    ->first();
            }

            if (!$user || !Hash::check($password, $user->password)) {
                return null;
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $maxAttempts = app()->environment('local') ? 60 : 20;

            return Limit::perMinute($maxAttempts)->by(
                strtolower((string) $request->input(Fortify::username(), '')) . '|' . $request->ip()
            );
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(10)->by($request->session()->get('login.id'));
        });
    }
}
