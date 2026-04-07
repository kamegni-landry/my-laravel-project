<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Trade extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'broker_trade_id',
        'symbol',
        'side',           // buy | sell
        'type',           // market | limit | stop
        'status',         // open | closed | cancelled
        'quantity',
        'entry_price',
        'exit_price',
        'current_price',
        'pnl',
        'pnl_percent',
        'fee',
        'broker',
        'opened_at',
        'closed_at',
        'notes',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'quantity'      => 'decimal:8',
            'entry_price'   => 'decimal:8',
            'exit_price'    => 'decimal:8',
            'current_price' => 'decimal:8',
            'pnl'           => 'decimal:2',
            'pnl_percent'   => 'decimal:4',
            'fee'           => 'decimal:8',
            'opened_at'     => 'datetime',
            'closed_at'     => 'datetime',
            'raw_data'      => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isProfit(): bool
    {
        return ($this->pnl ?? 0) >= 0;
    }

    public function getPnlColorClass(): string
    {
        return $this->isProfit() ? 'text-green-400' : 'text-red-400';
    }

    public function getFormattedPnl(): string
    {
        $sign = $this->isProfit() ? '+' : '';
        return $sign . number_format($this->pnl, 2) . ' $';
    }

    public function getSideLabel(): string
    {
        return $this->side === 'buy' ? 'Achat' : 'Vente';
    }

    public function getStatusLabel(): string
    {
        return match($this->status) {
            'open'      => 'Ouvert',
            'closed'    => 'Fermé',
            'cancelled' => 'Annulé',
            default     => $this->status,
        };
    }

    // Scopes
    public function scopeThisWeek($query)
    {
        return $query->whereBetween('closed_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereBetween('closed_at', [now()->startOfMonth(), now()->endOfMonth()]);
    }

    public function scopeByPeriod($query, string $period)
    {
        return match($period) {
            'today'  => $query->whereDate('closed_at', today()),
            'week'   => $query->thisWeek(),
            'month'  => $query->thisMonth(),
            '3month' => $query->where('closed_at', '>=', now()->subMonths(3)),
            'year'   => $query->whereYear('closed_at', now()->year),
            default  => $query,
        };
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }
}
