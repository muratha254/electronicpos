<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            static $setting;

            if ($setting === null) {
                try {
                    $setting = Setting::query()->first();
                } catch (\Throwable) {
                    $setting = null;
                }

                $setting ??= new Setting([
                    'nama_perusahaan' => config('app.name', 'App'),
                    'path_logo' => '',
                ]);
            }

            $view->with('setting', $setting);
        });
    }
}
