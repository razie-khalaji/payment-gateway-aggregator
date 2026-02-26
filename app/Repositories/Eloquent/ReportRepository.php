<?php

namespace App\Repositories\Eloquent;

use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Repositories\Contracts\ReportRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class ReportRepository implements ReportRepositoryInterface
{
    public function transactionSummary(): array
    {
        $rows = Transaction::query()
            ->select('gateway', 'status')
            ->selectRaw('COUNT(*) as total')
            ->whereNotNull('gateway')
            ->groupBy('gateway', 'status')
            ->get();

        $statusKeys = collect(TransactionStatus::cases())
            ->mapWithKeys(fn($case) => [$case->value => strtolower($case->name)]);

        return $rows->groupBy('gateway')->map(function ($items, $gateway) use ($statusKeys) {

            $result = ['gateway' => $gateway];

            foreach ($statusKeys as $name) {
                $result[$name] = 0;
            }

            foreach ($items as $item) {
                $result[$statusKeys[$item->status]] = (int) $item->total;
            }

            return $result;

        })->values()->toArray();
    }
    public function gatewaySuccessRate(): array
    {
        $rows = Transaction::query()
            ->whereIn('status', [
                TransactionStatus::SUCCESS->value,
                TransactionStatus::FAILED->value,
            ])
            ->select('gateway')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as success_count', [
                TransactionStatus::SUCCESS->value
            ])
            ->groupBy('gateway')
            ->get();

        return $rows->map(function ($row) {
            return [
                'gateway' => $row->gateway,
                'success_rate' => $row->total > 0
                    ? round(($row->success_count / $row->total) * 100, 2)
                    : 0,
            ];
        })->values()->toArray();
    }
}
