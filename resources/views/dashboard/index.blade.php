@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')

{{-- Header & Period selector --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
    <div>
        <h1 style="font-size:20px;font-weight:700;letter-spacing:-0.5px;">Tableau de bord</h1>
        <p style="font-size:13px;color:var(--c-muted);margin-top:2px;">
            Broker: <strong style="color:var(--c-accent);">{{ auth()->user()->getBrokerLabel() }}</strong>
            @if(auth()->user()->broker_connected)
                <span style="color:var(--c-green);"> • Connecté</span>
            @else
                <span style="color:var(--c-red);"> • Mode Démo</span>
                <a href="{{ route('broker.settings') }}" style="color:var(--c-accent);margin-left:6px;font-size:12px;">Connecter mon compte →</a>
            @endif
        </p>
    </div>

    <div style="display:flex;align-items:center;gap:8px;">
        @foreach(['today'=>"Aujourd'hui", 'week'=>'7 jours', 'month'=>'Ce mois', '3month'=>'3 mois', 'year'=>'Cette année'] as $val => $label)
        <a href="{{ route('dashboard', ['period'=>$val]) }}"
           style="padding:5px 12px;border-radius:7px;font-size:12px;font-weight:500;text-decoration:none;border:1px solid var(--c-border);
                  {{ $period === $val ? 'background:var(--c-accent);color:#fff;border-color:var(--c-accent);' : 'color:var(--c-muted);' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>
</div>

{{-- Stat Cards --}}
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:1.25rem;">
    @php
    $cards = [
        ['label'=>'PNL Net', 'value'=>($stats['net_pnl'] >= 0 ? '+' : '') . '$' . number_format($stats['net_pnl'], 2), 'color'=>$stats['net_pnl'] >= 0 ? 'var(--c-green)' : 'var(--c-red)', 'top'=>'var(--c-green)', 'sub'=>$stats['trades_count'] . ' trades fermés'],
        ['label'=>'Taux de réussite', 'value'=>$stats['win_rate'] . '%', 'color'=>$stats['win_rate'] >= 50 ? 'var(--c-green)' : 'var(--c-red)', 'top'=>'var(--c-blue)', 'sub'=>$stats['win_count'] . ' gagnants / ' . $stats['loss_count'] . ' perdants'],
        ['label'=>'Solde Total', 'value'=>'$' . number_format($account->total_balance ?? 0, 2), 'color'=>'var(--c-text)', 'top'=>'var(--c-accent)', 'sub'=>'Disponible: $' . number_format($account->available_balance ?? 0, 2)],
        ['label'=>'Meilleur Trade', 'value'=>'+$' . number_format($stats['best_trade'], 2), 'color'=>'var(--c-green)', 'top'=>'var(--c-green)', 'sub'=>'Pire: -$' . number_format(abs($stats['worst_trade']), 2)],
        ['label'=>'Profit Factor', 'value'=>$stats['profit_factor'], 'color'=>$stats['profit_factor'] >= 1 ? 'var(--c-green)' : 'var(--c-red)', 'top'=>'var(--c-amber)', 'sub'=>'PNL Latent: $' . number_format($stats['unrealized_pnl'], 2)],
    ];
    @endphp

    @foreach($cards as $card)
    <div style="background:var(--c-card);border:1px solid var(--c-border);border-radius:12px;padding:1rem 1.25rem;position:relative;overflow:hidden;transition:border-color 0.2s;" onmouseover="this.style.borderColor=this.dataset.color" onmouseout="this.style.borderColor=''" data-color="{{ $card['top'] }}">
        <div style="position:absolute;top:0;left:0;right:0;height:2px;background:{{ $card['top'] }};"></div>
        <div style="font-size:11px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.7px;margin-bottom:6px;">{{ $card['label'] }}</div>
        <div style="font-size:22px;font-weight:700;letter-spacing:-0.5px;color:{{ $card['color'] }};font-family:var(--font-mono);">{{ $card['value'] }}</div>
        <div style="font-size:11px;color:var(--c-muted);margin-top:4px;">{{ $card['sub'] }}</div>
    </div>
    @endforeach
</div>

{{-- Charts Row --}}
<div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-bottom:1.25rem;">

    {{-- PNL Chart --}}
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
            <div style="font-size:13px;font-weight:600;">Évolution du PNL (30 jours)</div>
            <div style="display:flex;gap:12px;font-size:11px;color:var(--c-muted);">
                <span><span style="display:inline-block;width:10px;height:10px;background:var(--c-accent);border-radius:2px;margin-right:4px;"></span>Cumulatif</span>
                <span><span style="display:inline-block;width:10px;height:10px;background:var(--c-blue);border-radius:2px;margin-right:4px;"></span>Journalier</span>
            </div>
        </div>
        <div style="position:relative;width:100%;height:220px;">
            <canvas id="pnlChart"></canvas>
        </div>
    </div>

    {{-- Monthly Bar Chart --}}
    <div class="card">
        <div style="font-size:13px;font-weight:600;margin-bottom:1rem;">PNL Mensuel (12 mois)</div>
        <div style="position:relative;width:100%;height:220px;">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>
</div>

{{-- Bottom Row --}}
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:1.25rem;">

    {{-- By Symbol --}}
    <div class="card">
        <div style="font-size:13px;font-weight:600;margin-bottom:1rem;">Performance par Actif</div>
        @forelse($bySymbol as $sym)
        <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--c-border);">
            <div>
                <div style="font-weight:600;font-size:13px;">{{ $sym['symbol'] }}</div>
                <div style="font-size:11px;color:var(--c-muted);">{{ $sym['trades'] }} trades • {{ $sym['win_rate'] }}% win</div>
            </div>
            <div style="font-family:var(--font-mono);font-size:13px;color:{{ $sym['pnl'] >= 0 ? 'var(--c-green)' : 'var(--c-red)' }};font-weight:600;">
                {{ $sym['pnl'] >= 0 ? '+' : '' }}${{ number_format($sym['pnl'], 2) }}
            </div>
        </div>
        @empty
        <p style="color:var(--c-muted);font-size:13px;">Aucun trade sur cette période.</p>
        @endforelse
    </div>

    {{-- Open Positions --}}
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
            <div style="font-size:13px;font-weight:600;">Positions Ouvertes</div>
            <span style="font-size:12px;font-weight:600;color:{{ $stats['unrealized_pnl'] >= 0 ? 'var(--c-green)' : 'var(--c-red)' }};">
                {{ $stats['unrealized_pnl'] >= 0 ? '+' : '' }}${{ number_format($stats['unrealized_pnl'], 2) }}
            </span>
        </div>
        @forelse($openTrades as $trade)
        <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--c-border);">
            <div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <strong style="font-size:13px;">{{ $trade->symbol }}</strong>
                    <span style="font-size:10px;padding:2px 6px;border-radius:4px;font-weight:600;
                        {{ $trade->side === 'buy' ? 'background:rgba(16,185,129,0.15);color:var(--c-green)' : 'background:rgba(239,68,68,0.15);color:var(--c-red)' }}">
                        {{ strtoupper($trade->side) }}
                    </span>
                </div>
                <div style="font-size:11px;color:var(--c-muted);">{{ $trade->quantity }} @ ${{ number_format($trade->entry_price, 2) }}</div>
            </div>
            <div style="font-family:var(--font-mono);font-size:12px;color:{{ ($trade->pnl ?? 0) >= 0 ? 'var(--c-green)' : 'var(--c-red)' }};">
                {{ ($trade->pnl ?? 0) >= 0 ? '+' : '' }}${{ number_format($trade->pnl ?? 0, 2) }}
            </div>
        </div>
        @empty
        <p style="color:var(--c-muted);font-size:13px;text-align:center;padding:2rem 0;">Aucune position ouverte</p>
        @endforelse
    </div>

    {{-- Heatmap --}}
    <div class="card">
        <div style="font-size:13px;font-weight:600;margin-bottom:1rem;">Heatmap Performance (12 semaines)</div>
        <div style="display:flex;gap:3px;flex-wrap:wrap;">
            @foreach($heatmap as $week)
                @foreach($week as $day)
                @php
                $color = match($day['level']) {
                    'strong-win'  => '#065f46',
                    'win'         => '#059669',
                    'small-win'   => '#34d399',
                    'small-loss'  => '#fca5a5',
                    'loss'        => '#ef4444',
                    'strong-loss' => '#991b1b',
                    default       => 'var(--c-border)',
                };
                @endphp
                <div title="{{ $day['date'] }}: ${{ $day['pnl'] }} ({{ $day['count'] }} trades)"
                     style="width:14px;height:14px;border-radius:3px;background:{{ $color }};cursor:default;"></div>
                @endforeach
            @endforeach
        </div>
        <div style="display:flex;align-items:center;gap:8px;margin-top:10px;font-size:10px;color:var(--c-muted);">
            <span>Perte</span>
            @foreach(['#991b1b','#ef4444','#fca5a5','var(--c-border)','#34d399','#059669','#065f46'] as $c)
            <div style="width:12px;height:12px;border-radius:2px;background:{{ $c }};"></div>
            @endforeach
            <span>Gain</span>
        </div>
    </div>
</div>

{{-- Recent Trades --}}
<div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
        <div style="font-size:13px;font-weight:600;">Trades Récents</div>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('trades.export', ['period'=>$period]) }}" style="font-size:12px;color:var(--c-muted);text-decoration:none;padding:4px 10px;border:1px solid var(--c-border);border-radius:6px;">
                ↓ CSV
            </a>
            <a href="{{ route('trades.index') }}" style="font-size:12px;color:var(--c-accent);text-decoration:none;">
                Voir tout →
            </a>
        </div>
    </div>
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="font-size:11px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.5px;">
                <th style="text-align:left;padding-bottom:8px;border-bottom:1px solid var(--c-border);">Date</th>
                <th style="text-align:left;padding-bottom:8px;border-bottom:1px solid var(--c-border);">Symbole</th>
                <th style="text-align:left;padding-bottom:8px;border-bottom:1px solid var(--c-border);">Côté</th>
                <th style="text-align:right;padding-bottom:8px;border-bottom:1px solid var(--c-border);">Quantité</th>
                <th style="text-align:right;padding-bottom:8px;border-bottom:1px solid var(--c-border);">Prix</th>
                <th style="text-align:right;padding-bottom:8px;border-bottom:1px solid var(--c-border);">PNL</th>
                <th style="text-align:right;padding-bottom:8px;border-bottom:1px solid var(--c-border);">%</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentTrades as $trade)
            <tr style="border-bottom:1px solid var(--c-border);">
                <td style="padding:9px 0;font-size:12px;color:var(--c-muted);">{{ $trade->closed_at?->format('d/m H:i') }}</td>
                <td style="padding:9px 0;font-weight:600;font-size:13px;">{{ $trade->symbol }}</td>
                <td style="padding:9px 0;">
                    <span style="font-size:10px;padding:2px 7px;border-radius:4px;font-weight:600;
                        {{ $trade->side === 'buy' ? 'background:rgba(16,185,129,0.12);color:var(--c-green)' : 'background:rgba(239,68,68,0.12);color:var(--c-red)' }}">
                        {{ $trade->getSideLabel() }}
                    </span>
                </td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:12px;">{{ $trade->quantity }}</td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:12px;">${{ number_format($trade->entry_price, 2) }}</td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:13px;font-weight:600;color:{{ $trade->isProfit() ? 'var(--c-green)' : 'var(--c-red)' }};">
                    {{ $trade->getFormattedPnl() }}
                </td>
                <td style="padding:9px 0;text-align:right;font-size:12px;color:{{ $trade->isProfit() ? 'var(--c-green)' : 'var(--c-red)' }};">
                    {{ $trade->isProfit() ? '+' : '' }}{{ number_format($trade->pnl_percent, 2) }}%
                </td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--c-muted);font-size:13px;">
                Aucun trade. <a href="{{ route('broker.settings') }}" style="color:var(--c-accent);">Connectez votre broker</a> pour importer vos données.
            </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
const isDark = document.getElementById('html-root').classList.contains('dark');
const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
const tickColor = '#64748b';

const dailyData = @json($dailyPnl);
const monthlyData = @json($monthlyPnl);

// PNL Chart
new Chart(document.getElementById('pnlChart'), {
    type: 'bar',
    data: {
        labels: dailyData.map(d => d.label),
        datasets: [
            {
                type: 'line',
                label: 'Cumulatif',
                data: dailyData.map(d => d.cumulative),
                borderColor: '#00d4a1',
                borderWidth: 2,
                fill: false,
                tension: 0.4,
                pointRadius: 0,
                yAxisID: 'y1',
            },
            {
                type: 'bar',
                label: 'Journalier',
                data: dailyData.map(d => d.pnl),
                backgroundColor: dailyData.map(d => d.pnl >= 0 ? 'rgba(16,185,129,0.6)' : 'rgba(239,68,68,0.6)'),
                borderRadius: 4,
                yAxisID: 'y',
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: isDark ? '#141821' : '#fff',
                borderColor: 'rgba(255,255,255,0.1)',
                borderWidth: 1,
                titleColor: tickColor,
                bodyColor: isDark ? '#f1f5f9' : '#0f172a',
                callbacks: {
                    label: ctx => (ctx.raw >= 0 ? '+' : '') + '$' + ctx.raw.toFixed(2)
                }
            }
        },
        scales: {
            x: { grid: { color: gridColor }, ticks: { color: tickColor, maxTicksLimit: 10 }, border: { display: false } },
            y: { grid: { color: gridColor }, ticks: { color: tickColor, callback: v => '$' + v }, border: { display: false } },
            y1: { position: 'right', grid: { display: false }, ticks: { color: '#00d4a1', callback: v => '$' + v }, border: { display: false } }
        }
    }
});

// Monthly Chart
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: monthlyData.map(d => d.label),
        datasets: [{
            data: monthlyData.map(d => d.pnl),
            backgroundColor: monthlyData.map(d => d.pnl >= 0 ? 'rgba(16,185,129,0.7)' : 'rgba(239,68,68,0.7)'),
            borderRadius: 5,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: isDark ? '#141821' : '#fff',
                borderColor: 'rgba(255,255,255,0.1)',
                borderWidth: 1,
                titleColor: tickColor,
                bodyColor: isDark ? '#f1f5f9' : '#0f172a',
                callbacks: {
                    label: ctx => (ctx.raw >= 0 ? '+' : '') + '$' + ctx.raw.toFixed(2),
                    afterLabel: ctx => monthlyData[ctx.dataIndex].win_rate + '% win rate'
                }
            }
        },
        scales: {
            x: { grid: { display: false }, ticks: { color: tickColor }, border: { display: false } },
            y: { grid: { color: gridColor }, ticks: { color: tickColor, callback: v => '$' + v }, border: { display: false } }
        }
    }
});
</script>
@endsection
