<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
        'status',
        'refunded_amount',
        'gateway',
        'paid_at',
    ];
    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }
}
