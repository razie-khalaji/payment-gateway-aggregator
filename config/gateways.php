<?php

return [
    'min_amount' => 50_000,
    'mock_success_rate' => 80,

    'drivers' => [
        \App\Gateways\GatewayA::class,
        \App\Gateways\GatewayB::class,
        \App\Gateways\GatewayC::class,
    ],

    'A' => ['limit' => 500_000, 'name' => 'gateway_a'],
    'B' => ['limit' => 5_000_000, 'name' => 'gateway_b'],
    'C' => ['limit' => 100_000_000, 'name' => 'gateway_c'],

    'circuit_breaker' => [
        'failure_threshold' => 3,
        'disable_seconds' => 300,
        'alert_after_seconds'=> 900
    ],
    'refund' => ['window_hours' => 72],
];
