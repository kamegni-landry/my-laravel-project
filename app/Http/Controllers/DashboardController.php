<?php

namespace App\Http\Controllers;

use App\Models\Trade;
use App\Models\BrokerAccount;
use App\Services\StatsService;
use App\Services\BrokerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user   = Auth::user();
        $period = $request->get('period', 'month');

        $statsService = new StatsService($user);
        $stats        = $statsService->getSummary($period);
        $dailyPnl     = $statsService->getDailyPnl(30);
        $monthlyPnl   = $statsService->getMonthlyPnl(12);
        $heatmap      = $statsService->getWeeklyHeatmap();
        $bySymbol     = $statsService->getSymbolBreakdown($period);

        $account = BrokerAccount::where('user_id', $user->id)
            ->where('broker', $user->broker ?? 'demo')
            ->latest()
            ->first();

        $openTrades = Trade::where('user_id', $user->id)
            ->open()
            ->latest()
            ->take(10)
            ->get();

        $recentTrades = Trade::where('user_id', $user->id)
            ->closed()
            ->latest('closed_at')
            ->take(20)
            ->get();

        return view('dashboard.index', compact(
            'stats', 'dailyPnl', 'monthlyPnl', 'heatmap',
            'bySymbol', 'account', 'openTrades', 'recentTrades', 'period'
        ));
    }

    public function sync(Request $request)
    {
        $user   = Auth::user();
        $broker = new BrokerService($user);
        $result = $broker->syncAll();

        if ($result['success']) {
            return redirect()->route('dashboard')
                ->with('success', "Synchronisation réussie. {$result['trades_count']} trades importés.");
        }

        return redirect()->route('dashboard')
            ->with('error', "Erreur de synchronisation: {$result['error']}");
    }

    public function apiStats(Request $request)
    {
        $user   = Auth::user();
        $period = $request->get('period', 'month');

        $statsService = new StatsService($user);

        return response()->json([
            'summary'   => $statsService->getSummary($period),
            'daily'     => $statsService->getDailyPnl(30),
            'monthly'   => $statsService->getMonthlyPnl(12),
            'by_symbol' => $statsService->getSymbolBreakdown($period),
        ]);
    }
}
