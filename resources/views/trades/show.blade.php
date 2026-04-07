@extends('layouts.app')
@section('title', 'Détail Trade')

@section('content')
<div style="max-width:800px;margin:0 auto;">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:1.5rem;">
        <a href="{{ route('trades.index') }}" style="color:var(--c-muted);text-decoration:none;font-size:13px;">← Retour</a>
        <h1 style="font-size:18px;font-weight:700;">{{ $trade->symbol }}</h1>
        <span style="font-size:11px;padding:3px 9px;border-radius:5px;font-weight:600;{{ $trade->side==='buy'?'background:rgba(16,185,129,0.12);color:var(--c-green)':'background:rgba(239,68,68,0.12);color:var(--c-red)' }}">{{ $trade->getSideLabel() }}</span>
    </div>

    <div style="background:var(--c-card);border:1px solid var(--c-border);border-radius:14px;padding:2rem;text-align:center;margin-bottom:1.25rem;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;height:3px;background:{{ $trade->isProfit()?'var(--c-green)':'var(--c-red)' }};"></div>
        <div style="font-size:11px;color:var(--c-muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:0.7px;">Résultat du trade</div>
        <div style="font-size:48px;font-weight:700;font-family:var(--font-mono);color:{{ $trade->isProfit()?'var(--c-green)':'var(--c-red)' }};letter-spacing:-1px;">{{ $trade->getFormattedPnl() }}</div>
        <div style="font-size:16px;color:{{ $trade->isProfit()?'var(--c-green)':'var(--c-red)' }};margin-top:4px;font-family:var(--font-mono);">{{ $trade->isProfit()?'▲':'▼' }} {{ abs($trade->pnl_percent) }}%</div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="card">
            <div style="font-size:11px;font-weight:600;margin-bottom:12px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.5px;">Détails ordre</div>
            @foreach([['Symbole',$trade->symbol],['Côté',$trade->getSideLabel()],['Type',ucfirst($trade->type)],['Quantité',$trade->quantity],['Broker',ucfirst($trade->broker)]] as [$k,$v])
            <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--c-border);">
                <span style="font-size:12px;color:var(--c-muted);">{{ $k }}</span>
                <span style="font-size:12px;font-weight:500;font-family:var(--font-mono);">{{ $v }}</span>
            </div>
            @endforeach
        </div>
        <div class="card">
            <div style="font-size:11px;font-weight:600;margin-bottom:12px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.5px;">Prix & PNL</div>
            @foreach([['Prix Entrée','$'.number_format($trade->entry_price,4)],['Prix Sortie',$trade->exit_price?'$'.number_format($trade->exit_price,4):'—'],['PNL Brut',($trade->pnl>=0?'+':'').'$'.number_format($trade->pnl,2)],['Frais','-$'.number_format($trade->fee,6)],['Rendement',($trade->pnl_percent>=0?'+':'').number_format($trade->pnl_percent,4).'%']] as [$k,$v])
            <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--c-border);">
                <span style="font-size:12px;color:var(--c-muted);">{{ $k }}</span>
                <span style="font-size:12px;font-weight:500;font-family:var(--font-mono);">{{ $v }}</span>
            </div>
            @endforeach
        </div>
        <div class="card">
            <div style="font-size:11px;font-weight:600;margin-bottom:12px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.5px;">Timing</div>
            @foreach([['Ouvert le',$trade->opened_at?->format('d/m/Y H:i:s')?? '—'],['Fermé le',$trade->closed_at?->format('d/m/Y H:i:s')?? '—'],['Durée',$trade->opened_at&&$trade->closed_at?$trade->opened_at->diffForHumans($trade->closed_at,true):'—']] as [$k,$v])
            <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--c-border);">
                <span style="font-size:12px;color:var(--c-muted);">{{ $k }}</span>
                <span style="font-size:12px;font-weight:500;">{{ $v }}</span>
            </div>
            @endforeach
        </div>
        @if($trade->raw_data)
        <div class="card">
            <div style="font-size:11px;font-weight:600;margin-bottom:12px;color:var(--c-muted);text-transform:uppercase;letter-spacing:0.5px;">Données Broker</div>
            <pre style="font-size:10px;color:var(--c-muted);font-family:var(--font-mono);overflow:auto;max-height:150px;line-height:1.5;">{{ json_encode($trade->raw_data,JSON_PRETTY_PRINT) }}</pre>
        </div>
        @endif
    </div>
</div>
@endsection
