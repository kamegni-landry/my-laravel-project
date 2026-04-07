<?php

namespace App\Http\Controllers;

use App\Models\Trade;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TradeController extends Controller
{
    public function index(Request $request)
    {
        $user   = Auth::user();
        $period = $request->get('period', 'month');
        $status = $request->get('status', 'all');
        $symbol = $request->get('symbol');

        $query = Trade::where('user_id', $user->id)->byPeriod($period);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($symbol) {
            $query->where('symbol', 'like', "%{$symbol}%");
        }

        $trades = $query->latest('closed_at')->paginate(25);

        $statsService = new StatsService($user);
        $stats        = $statsService->getSummary($period);
        $bySymbol     = $statsService->getSymbolBreakdown($period);

        return view('trades.index', compact('trades', 'stats', 'bySymbol', 'period', 'status', 'symbol'));
    }

    public function show(Trade $trade)
    {
        abort_if($trade->user_id !== Auth::id(), 403);
        return view('trades.show', compact('trade'));
    }

    public function exportCsv(Request $request)
    {
        $user   = Auth::user();
        $period = $request->get('period', 'month');

        $trades = Trade::where('user_id', $user->id)
            ->closed()
            ->byPeriod($period)
            ->latest('closed_at')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="trades_' . $period . '_' . now()->format('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($trades) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM UTF-8

            fputcsv($file, ['Date', 'Symbole', 'Côté', 'Quantité', 'Prix Entrée', 'Prix Sortie', 'PNL ($)', 'PNL (%)', 'Frais', 'Broker'], ';');

            foreach ($trades as $trade) {
                fputcsv($file, [
                    $trade->closed_at?->format('d/m/Y H:i'),
                    $trade->symbol,
                    $trade->getSideLabel(),
                    $trade->quantity,
                    $trade->entry_price,
                    $trade->exit_price,
                    $trade->pnl,
                    $trade->pnl_percent,
                    $trade->fee,
                    $trade->broker,
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
