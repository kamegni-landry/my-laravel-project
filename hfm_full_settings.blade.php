@extends('layouts.app')
@section('title', 'Connexion HFM')

@section('content')
<div style="max-width:700px;margin:0 auto;">

    <h1 style="font-size:20px;font-weight:700;margin-bottom:4px;">Connexion Broker</h1>
    <p style="font-size:13px;color:var(--c-muted);margin-bottom:1.5rem;">Liez votre compte HFM (ou autre broker MT4/MT5) via MetaApi.</p>

    @if($user->broker_connected)
    <div style="background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.25);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;">
        <div>
            <div style="font-weight:600;font-size:14px;color:var(--c-green);">✓ Connecté — {{ $user->getBrokerLabel() }}</div>
            <div style="font-size:12px;color:var(--c-muted);">Dernière sync: {{ $user->broker_connected_at?->diffForHumans() }}</div>
        </div>
        <form method="POST" action="{{ route('broker.disconnect') }}">
            @csrf
            <button type="submit" style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:var(--c-red);padding:6px 14px;border-radius:7px;font-size:12px;cursor:pointer;font-family:var(--font-main);">Déconnecter</button>
        </form>
    </div>
    @endif

    {{-- Notice MetaApi --}}
    <div style="background:rgba(59,130,246,0.07);border:1px solid rgba(59,130,246,0.2);border-radius:10px;padding:12px 1rem;margin-bottom:1.5rem;font-size:12px;color:var(--c-muted);">
        ℹ️ <strong style="color:var(--c-text);">HFM utilise MetaTrader</strong> — La connexion passe par 
        <a href="https://metaapi.cloud" target="_blank" style="color:var(--c-accent);">MetaApi.cloud</a> 
        (gratuit pour 1 compte MT). Vos identifiants ne sont jamais envoyés directement à notre serveur.
    </div>

    {{-- ÉTAPE 1 : MetaApi --}}
    <div class="card" style="margin-bottom:12px;">
        <div style="font-size:13px;font-weight:700;margin-bottom:1rem;display:flex;align-items:center;gap:8px;">
            <span style="width:22px;height:22px;border-radius:50%;background:var(--c-accent);color:#fff;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:700;">1</span>
            Créer un compte MetaApi et ajouter votre compte HFM
        </div>
        <ol style="font-size:12px;color:var(--c-muted);line-height:2;padding-left:1rem;">
            <li>Allez sur <a href="https://metaapi.cloud" target="_blank" style="color:var(--c-accent);">metaapi.cloud</a> → créez un compte gratuit</li>
            <li>Dans le dashboard MetaApi → <strong style="color:var(--c-text);">MetaTrader Accounts</strong> → <strong style="color:var(--c-text);">Add account</strong></li>
            <li>Entrez votre login HFM, mot de passe <strong style="color:var(--c-text);">investisseur</strong>, et le serveur (ex: <code>HFMarketsGlobal-Live5</code>)</li>
            <li>Copiez le <strong style="color:var(--c-text);">Token API</strong> (en haut à droite) et l'<strong style="color:var(--c-text);">Account ID</strong></li>
        </ol>

        <div style="background:var(--c-bg);border:1px solid var(--c-border);border-radius:8px;padding:10px 12px;font-size:11px;color:var(--c-muted);margin-top:8px;">
            <strong style="color:var(--c-text);">Où trouver le serveur HFM ?</strong><br>
            Ouvrez MT4/MT5 → <em>Fichier → Se connecter au compte de trading</em> → le nom du serveur s'affiche (ex: HFMarketsGlobal-Live5)
        </div>
    </div>

    {{-- ÉTAPE 2 : Formulaire --}}
    <div class="card">
        <div style="font-size:13px;font-weight:700;margin-bottom:1rem;display:flex;align-items:center;gap:8px;">
            <span style="width:22px;height:22px;border-radius:50%;background:var(--c-accent);color:#fff;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:700;">2</span>
            Entrez vos clés MetaApi
        </div>

        <form method="POST" action="{{ route('broker.connect') }}">
            @csrf
            <input type="hidden" name="broker" value="hfm">

            <div style="margin-bottom:12px;">
                <label class="form-label">MetaApi Token *</label>
                <input type="password" name="api_key" class="form-input" 
                       placeholder="eyJhbGciOiJSUzUxMiIsInR5cCI6..." 
                       autocomplete="off" required>
                <div style="font-size:11px;color:var(--c-muted);margin-top:3px;">
                    Trouvez-le dans MetaApi dashboard → icône profil → API Token
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label class="form-label">MetaApi Account ID *</label>
                <input type="text" name="api_secret" class="form-input" 
                       placeholder="e8867e25-fb3d-4a84-..." 
                       autocomplete="off" required>
                <div style="font-size:11px;color:var(--c-muted);margin-top:3px;">
                    Dans MetaApi → MetaTrader Accounts → cliquez sur votre compte → copiez l'ID
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label">Historique à importer</label>
                <select name="sync_days" class="form-input" style="width:200px;">
                    <option value="30">30 derniers jours</option>
                    <option value="90" selected>3 derniers mois</option>
                    <option value="180">6 derniers mois</option>
                    <option value="365">12 derniers mois</option>
                </select>
            </div>

            <div style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.25);border-radius:8px;padding:10px 12px;font-size:12px;color:var(--c-muted);margin-bottom:16px;">
                🔒 <strong style="color:var(--c-text);">Sécurité :</strong> Utilisez le <strong>mot de passe investisseur</strong> (lecture seule) dans MetaApi, pas votre mot de passe principal. Cela empêche toute action de trading depuis notre app.
            </div>

            <button type="submit" class="btn-primary" style="width:100%;padding:11px;font-size:14px;">
                📡 Connecter mon compte HFM
            </button>
        </form>
    </div>

    {{-- Autres brokers --}}
    <div class="card" style="margin-top:12px;">
        <div style="font-size:13px;font-weight:600;margin-bottom:12px;">Autres brokers disponibles</div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
            @foreach([
                ['demo','🎮','Mode Démo','Données simulées'],
                ['binance','🟡','Binance','Crypto Spot/Futures'],
                ['bybit','🔵','Bybit','Crypto Derivatives'],
            ] as [$val,$icon,$name,$desc])
            <a href="#" onclick="switchBroker('{{ $val }}')" 
               style="border:1px solid var(--c-border);border-radius:9px;padding:10px;text-decoration:none;display:block;transition:border-color .15s;"
               onmouseover="this.style.borderColor='var(--c-accent)'" 
               onmouseout="this.style.borderColor='var(--c-border)'">
                <div style="font-size:14px;margin-bottom:2px;">{{ $icon }}</div>
                <div style="font-size:12px;font-weight:600;color:var(--c-text);">{{ $name }}</div>
                <div style="font-size:11px;color:var(--c-muted);">{{ $desc }}</div>
            </a>
            @endforeach
        </div>
    </div>

</div>
<script>
function switchBroker(broker) {
    if (broker === 'demo') {
        if (confirm('Activer le mode démo ?')) {
            fetch('{{ route("broker.connect") }}', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                body: JSON.stringify({broker: 'demo', api_key: '', api_secret: ''})
            }).then(() => window.location.href = '{{ route("dashboard") }}');
        }
    } else {
        window.location.href = '{{ route("broker.settings") }}?broker=' + broker;
    }
}
</script>
@endsection
