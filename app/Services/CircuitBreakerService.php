<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CircuitBreakerService
{
    protected int $failureThreshold;
    protected int $disableSeconds;
    protected int $alertAfterSeconds;

    public function __construct()
    {
        $cfg = config('gateways.circuit_breaker', []);
        $this->failureThreshold  = (int) ($cfg['failure_threshold'] ?? 3);
        $this->disableSeconds    = (int) ($cfg['disable_seconds'] ?? 300); // 5 min
        $this->alertAfterSeconds = (int) ($cfg['alert_after_seconds'] ?? 900); // 15 min
    }

    public function recordFailure(string $gatewayName): void
    {
        $failKey = $this->failuresKey($gatewayName);

        $count = Cache::increment($failKey);

        Cache::put($failKey, $count, $this->disableSeconds);

        if ($count >= $this->failureThreshold) {
            $this->disableGateway($gatewayName);
        }
    }

    public function disableGateway(string $gatewayName): void
    {
        Cache::put($this->disabledKey($gatewayName), true, $this->disableSeconds);

        Cache::put(
            $this->disabledSinceKey($gatewayName),
            now()->timestamp,
            $this->disableSeconds
        );

        Cache::forget($this->alertedKey($gatewayName));

        Log::warning('Gateway disabled due to consecutive failures', [
            'gateway' => $gatewayName,
            'disabled_for_seconds' => $this->disableSeconds,
            'failure_threshold' => $this->failureThreshold,
        ]);
    }

    public function isDisabled(string $gatewayName): bool
    {
        $disabled = (bool) Cache::get($this->disabledKey($gatewayName), false);

        if ($disabled) {
            $this->maybeAlertLongDisable($gatewayName);
        }

        return $disabled;
    }

    public function resetFailures(string $gatewayName): void
    {
        Cache::forget($this->failuresKey($gatewayName));
        Cache::forget($this->disabledKey($gatewayName));
        Cache::forget($this->disabledSinceKey($gatewayName));
        Cache::forget($this->alertedKey($gatewayName));
    }

    private function maybeAlertLongDisable(string $gatewayName): void
    {
        if (Cache::get($this->alertedKey($gatewayName), false)) {
            return;
        }

        $since = Cache::get($this->disabledSinceKey($gatewayName));
        if (!$since) {
            return;
        }

        $disabledFor = now()->timestamp - (int) $since;

        if ($disabledFor >= $this->alertAfterSeconds) {
            Cache::put($this->alertedKey($gatewayName), true, 3600);

            Log::alert('Gateway disabled too long', [
                'gateway' => $gatewayName,
                'disabled_for_seconds' => $disabledFor,
                'threshold_seconds' => $this->alertAfterSeconds,
            ]);
        }
    }

    private function failuresKey(string $gatewayName): string
    {
        return "gateway_failures_{$gatewayName}";
    }

    private function disabledKey(string $gatewayName): string
    {
        return "gateway_disabled_{$gatewayName}";
    }

    private function disabledSinceKey(string $gatewayName): string
    {
        return "gateway_disabled_since_{$gatewayName}";
    }

    private function alertedKey(string $gatewayName): string
    {
        return "gateway_disabled_alerted_{$gatewayName}";
    }
}
