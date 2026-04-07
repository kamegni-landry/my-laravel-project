<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrokerAccount extends Model
{
    protected $fillable = [
        'user_id',
        'broker',
        'account_id',
        'label',
        'total_balance',
        'available_balance',
        'unrealized_pnl',
        'currency',
        'is_active',
        'last_synced_at',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'total_balance'     => 'decimal:2',
            'available_balance' => 'decimal:2',
            'unrealized_pnl'    => 'decimal:2',
            'is_active'         => 'boolean',
            'last_synced_at'    => 'datetime',
            'raw_data'          => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
