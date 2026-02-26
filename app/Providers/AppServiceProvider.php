<?php

namespace App\Providers;

use App\Gateways\Contracts\PaymentGatewayInterface;
use App\Repositories\Contracts\PaymentCallbackRepositoryInterface;
use App\Repositories\Contracts\RefundRepositoryInterface;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Eloquent\PaymentCallbackRepository;
use App\Repositories\Eloquent\RefundRepository;
use App\Repositories\Eloquent\ReportRepository;
use App\Repositories\Eloquent\TransactionRepository;
use App\Services\CircuitBreakerService;
use App\Services\PaymentRouter;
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

        $this->app->singleton(PaymentRouter::class, function ($app) {
            $gatewayClasses = config('gateways.drivers', []);
            $gatewayClasses = array_values(array_filter($gatewayClasses, fn ($cls) =>
                is_string($cls)
                && class_exists($cls)
                && is_subclass_of($cls, PaymentGatewayInterface::class)
            ));

            $gateways = array_map(fn ($cls) => $app->make($cls), $gatewayClasses);

            return new PaymentRouter(
                gateways: $gateways,
                circuitBreaker: $app->make(CircuitBreakerService::class),
                transactions: $app->make(\App\Repositories\Contracts\TransactionRepositoryInterface::class),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
