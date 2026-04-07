<?php

namespace App\Services;

use App\Models\Trade;
use App\Models\User;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class StatsService
{
    public function __construct(protected User $user) {}

    public function getSummary(string $period = 'month'): array
    {
        $trades = Trade::where('user_id', $this->user->id)
            ->closed()
            ->byPeriod($period)
            ->get();

        $openTrades = Trade::where('user_id', $this->user->id)
            ->open()
            ->get();

        $totalPnl     = $trades->sum('pnl');
        $totalFees    = $trades->sum('fee');
        $winTrades    = $trades->filter(fn($t) => $t->pnl > 0);
        $lossTrades   = $trades->filter(fn($t) => $t->pnl < 0);
        $winRate      = $trades->count() > 0
            ? round($winTrades->count() / $trades->count() * 100, 1)
            : 0;

        return [
            'period'           => $period,
            'total_pnl'        => round($totalPnl, 2),
            'total_fees'       => round($totalFees, 2),
            'net_pnl'          => round($totalPnl - $totalFees, 2),
            'trades_count'     => $trades->count(),
            'win_count'        => $winTrades->count(),
            'loss_count'       => $lossTrades->count(),
            'win_rate'         => $winRate,
            'best_trade'       => round($winTrades->max('pnl') ?? 0, 2),
            'worst_trade'      => round($lossTrades->min('pnl') ?? 0, 2),
            'avg_win'          => round($winTrades->avg('pnl') ?? 0, 2),
            'avg_loss'         => round($lossTrades->avg('pnl') ?? 0, 2),
            'open_trades'      => $openTrades->count(),
            'unrealized_pnl'   => round($openTrades->sum('pnl'), 2),
            'profit_factor'    => $this->calcProfitFactor($winTrades, $lossTrades),
        ];
    }

    public function getDailyPnl(int $days = 30): array
    {
        $trades = Trade::where('user_id', $this->user->id)
            ->closed()
            ->where('closed_at', '>=', now()->subDays($days))
            ->get()
            ->groupBy(fn($t) => $t->closed_at->format('Y-m-d'));

        $result = [];
        $cumulative = 0;
        $period = collect();

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $period->push($date);
        }

        foreach ($period as $date) {
            $dayTrades = $trades->get($date, collect());
            $dayPnl    = $dayTrades->sum('pnl');
            $cumulative += $dayPnl;

            $result[] = [
                'date'       => $date,
                'label'      => Carbon::parse($date)->format('d/m'),
                'pnl'        => round($dayPnl, 2),
                'cumulative' => round($cumulative, 2),
                'trades'     => $dayTrades->count(),
            ];
        }

        return $result;
    }

    public function getMonthlyPnl(int $months = 12): array
    {
        $result = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end   = now()->subMonths($i)->endOfMonth();

            $trades = Trade::where('user_id', $this->user->id)
                ->closed()
                ->whereBetween('closed_at', [$start, $end])
                ->get();

            $result[] = [
                'month'   => $start->format('M Y'),
                'label'   => $start->format('M'),
                'pnl'     => round($trades->sum('pnl'), 2),
                'trades'  => $trades->count(),
                'win_rate'=> $trades->count() > 0
                    ? round($trades->filter(fn($t) => $t->pnl > 0)->count() / $trades->count() * 100, 1)
                    : 0,
            ];
        }

        return $result;
    }

    public function getSymbolBreakdown(string $period = 'month'): array
    {
        return Trade::where('user_id', $this->user->id)
            ->closed()
            ->byPeriod($period)
            ->get()
            ->groupBy('symbol')
            ->map(fn($trades, $symbol) => [
                'symbol'   => $symbol,
                'pnl'      => round($trades->sum('pnl'), 2),
                'trades'   => $trades->count(),
                'win_rate' => $trades->count() > 0
                    ? round($trades->filter(fn($t) => $t->pnl > 0)->count() / $trades->count() * 100, 1)
                    : 0,
            ])
            ->sortByDesc('pnl')
            ->values()
            ->toArray();
    }

    public function getWeeklyHeatmap(): array
    {
        $trades = Trade::where('user_id', $this->user->id)
            ->closed()
            ->where('closed_at', '>=', now()->subDays(84))
            ->get();

        $result = [];
        for ($week = 11; $week >= 0; $week--) {
            $weekData = [];
            for ($day = 0; $day < 7; $day++) {
                $date      = now()->subWeeks($week)->startOfWeek()->addDays($day);
                $dayTrades = $trades->filter(fn($t) => $t->closed_at->format('Y-m-d') === $date->format('Y-m-d'));
                $pnl       = round($dayTrades->sum('pnl'), 2);

                $weekData[] = [
                    'date'  => $date->format('Y-m-d'),
                    'pnl'   => $pnl,
                    'count' => $dayTrades->count(),
                    'level' => $this->getPnlLevel($pnl),
                ];
            }
            $result[] = $weekData;
        }

        return $result;
    }

    private function getPnlLevel(float $pnl): string
    {
        if ($pnl > 200)       return 'strong-win';
        if ($pnl > 50)        return 'win';
        if ($pnl > 0)         return 'small-win';
        if ($pnl === 0.0)     return 'neutral';
        if ($pnl > -50)       return 'small-loss';
        if ($pnl > -200)      return 'loss';
        return 'strong-loss';
    }

    private function calcProfitFactor(Collection $wins, Collection $losses): float
    {
        $grossProfit = $wins->sum('pnl');
        $grossLoss   = abs($losses->sum('pnl'));

        return $grossLoss > 0 ? round($grossProfit / $grossLoss, 2) : 0;
    }
}
