@extends('layouts.app')
@section('title', 'Historique des Trades')

@section('content')

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
    <div>
        <h1 style="font-size:20px;font-weight:700;">Historique des Trades</h1>
        <p style="font-size:13px;color:var(--c-muted);">{{ $stats['trades_count'] }} trades · PNL Net:
            <strong style="color:{{ $stats['net_pnl'] >= 0 ? 'var(--c-green)' : 'var(--c-red)' }};">
                {{ $stats['net_pnl'] >= 0 ? '+' : '' }}${{ number_format($stats['net_pnl'], 2) }}
            </strong>
        </p>
    </div>
    <a href="{{ route('trades.export', ['period'=>$period]) }}" class="btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;padding:8px 16px;">
        ↓ Exporter CSV
    </a>
</div>

{{-- Filters --}}
<div class="card" style="margin-bottom:1.25rem;">
    <form method="GET" action="{{ route('trades.index') }}" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <div>
            <label class="form-label">Période</label>
            <select name="period" class="form-input" style="width:140px;">
                @foreach(['today'=>"Aujourd'hui",'week'=>'7 jours','month'=>'Ce mois','3month'=>'3 mois','year'=>"Cette année",'all'=>'Tout'] as $v=>$l)
                <option value="{{ $v }}" {{ $period === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Statut</label>
            <select name="status" class="form-input" style="width:120px;">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tous</option>
                <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Fermés</option>
                <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Ouverts</option>
            </select>
        </div>
        <div>
            <label class="form-label">Symbole</label>
            <input type="text" name="symbol" value="{{ $symbol }}" class="form-input" style="width:130px;" placeholder="BTC, ETH...">
        </div>
        <button type="submit" class="btn-primary">Filtrer</button>
        <a href="{{ route('trades.index') }}" style="font-size:13px;color:var(--c-muted);text-decoration:none;align-self:center;">Réinitialiser</a>
    </form>
</div>

{{-- Stats mini --}}
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:1.25rem;">
    @foreach([
        ['PNL Total', ($stats['total_pnl'] >= 0 ? '+' : '') . '$' . number_format($stats['total_pnl'], 2), $stats['total_pnl'] >= 0 ? 'var(--c-green)' : 'var(--c-red)'],
        ['Win Rate', $stats['win_rate'] . '%', $stats['win_rate'] >= 50 ? 'var(--c-green)' : 'var(--c-amber)'],
        ['Profit Factor', $stats['profit_factor'], $stats['profit_factor'] >= 1 ? 'var(--c-green)' : 'var(--c-red)'],
        ['Frais Totaux', '-$' . number_format($stats['total_fees'], 2), 'var(--c-red)'],
    ] as [$label, $val, $color])
    <div style="background:var(--c-card);border:1px solid var(--c-border);border-radius:10px;padding:10px 14px;">
        <div style="font-size:11px;color:var(--c-muted);margin-bottom:4px;">{{ $label }}</div>
        <div style="font-size:18px;font-weight:700;color:{{ $color }};font-family:var(--font-mono);">{{ $val }}</div>
    </div>
    @endforeach
</div>

{{-- Trades Table --}}
<div class="card">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="font-size:11px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.5px;">
                @foreach(['Date Fermeture','Symbole','Côté','Type','Quantité','Prix Entrée','Prix Sortie','PNL','%','Frais','Actions'] as $h)
                <th style="text-align:{{ in_array($h,['Quantité','Prix Entrée','Prix Sortie','PNL','%','Frais']) ? 'right' : 'left' }};padding-bottom:10px;border-bottom:1px solid var(--c-border);white-space:nowrap;">{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($trades as $trade)
            <tr style="border-bottom:1px solid var(--c-border);" onmouseover="this.style.background='rgba(255,255,255,0.02)'" onmouseout="this.style.background=''">
                <td style="padding:9px 0;font-size:12px;color:var(--c-muted);white-space:nowrap;">
                    {{ $trade->closed_at?->format('d/m/Y') }}<br>
                    <span style="font-size:11px;">{{ $trade->closed_at?->format('H:i') }}</span>
                </td>
                <td style="padding:9px 12px 9px 0;font-weight:600;font-size:13px;">{{ $trade->symbol }}</td>
                <td style="padding:9px 0;">
                    <span style="font-size:10px;padding:2px 7px;border-radius:4px;font-weight:600;
                        {{ $trade->side === 'buy' ? 'background:rgba(16,185,129,0.12);color:var(--c-green)' : 'background:rgba(239,68,68,0.12);color:var(--c-red)' }}">
                        {{ $trade->getSideLabel() }}
                    </span>
                </td>
                <td style="padding:9px 8px;font-size:12px;color:var(--c-muted);">{{ ucfirst($trade->type) }}</td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:12px;">{{ $trade->quantity }}</td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:12px;">${{ number_format($trade->entry_price, 2) }}</td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:12px;">
                    {{ $trade->exit_price ? '$' . number_format($trade->exit_price, 2) : '—' }}
                </td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:13px;font-weight:700;color:{{ $trade->isProfit() ? 'var(--c-green)' : 'var(--c-red)' }};">
                    {{ $trade->getFormattedPnl() }}
                </td>
                <td style="padding:9px 0;text-align:right;font-size:12px;color:{{ $trade->isProfit() ? 'var(--c-green)' : 'var(--c-red)' }};">
                    {{ $trade->isProfit() ? '+' : '' }}{{ number_format($trade->pnl_percent, 2) }}%
                </td>
                <td style="padding:9px 0;text-align:right;font-family:var(--font-mono);font-size:11px;color:var(--c-muted);">
                    ${{ number_format($trade->fee, 4) }}
                </td>
                <td style="padding:9px 0;text-align:right;">
                    <a href="{{ route('trades.show', $trade) }}" style="font-size:11px;color:var(--c-accent);text-decoration:none;">Détails</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="11" style="text-align:center;padding:3rem;color:var(--c-muted);font-size:13px;">
                Aucun trade trouvé.
                <a href="{{ route('broker.settings') }}" style="color:var(--c-accent);">Connectez votre broker →</a>
            </td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Pagination --}}
    @if($trades->hasPages())
    <div style="margin-top:1rem;display:flex;justify-content:center;">
        {{ $trades->appends(request()->query())->links() }}
    </div>
    @endif
</div>
@endsection
