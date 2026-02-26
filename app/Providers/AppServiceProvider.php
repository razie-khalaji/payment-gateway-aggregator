<?php

namespace App\Providers;

use App\Repositories\Contracts\PaymentCallbackRepositoryInterface;
use App\Repositories\Contracts\RefundRepositoryInterface;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Eloquent\PaymentCallbackRepository;
use App\Repositories\Eloquent\RefundRepository;
use App\Repositories\Eloquent\ReportRepository;
use App\Repositories\Eloquent\TransactionRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            TransactionRepositoryInterface::class,
            TransactionRepository::class
        );

        $this->app->singleton(
            RefundRepositoryInterface::class,
            RefundRepository::class
        );

        $this->app->singleton(
            PaymentCallbackRepositoryInterface::class,
            PaymentCallbackRepository::class
        );

        $this->app->singleton(
            ReportRepositoryInterface::class,
            ReportRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
