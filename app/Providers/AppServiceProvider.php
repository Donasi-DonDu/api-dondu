<?php

namespace App\Providers;

use App\Repositories\Contracts\PasswordOtpInterface;
use App\Repositories\Contracts\UserInterface;
use App\Repositories\Eloquents\PasswordOtpEloquent;
use App\Repositories\Eloquents\UserEloquent;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserInterface::class, UserEloquent::class);
        $this->app->bind(PasswordOtpInterface::class, PasswordOtpEloquent::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
