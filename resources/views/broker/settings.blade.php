@extends('layouts.app')
@section('title', 'Connexion Broker')

@section('content')
<div style="max-width:680px;margin:0 auto;">

    <h1 style="font-size:20px;font-weight:700;margin-bottom:4px;">Connexion Broker</h1>
    <p style="font-size:13px;color:var(--c-muted);margin-bottom:1.5rem;">Liez votre compte de trading réel pour synchroniser vos trades automatiquement.</p>

    {{-- Current status --}}
    @if($user->broker_connected)
    <div style="background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.25);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;">
        <div>
            <div style="font-weight:600;font-size:14px;color:var(--c-green);">✓ Connecté à {{ $user->getBrokerLabel() }}</div>
            <div style="font-size:12px;color:var(--c-muted);margin-top:2px;">Dernière sync: {{ $user->broker_connected_at?->diffForHumans() }}</div>
        </div>
        <form method="POST" action="{{ route('broker.disconnect') }}" onsubmit="return confirm('Déconnecter le broker ?')">
            @csrf
            <button type="submit" style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:var(--c-red);padding:6px 14px;border-radius:7px;font-size:12px;cursor:pointer;font-family:var(--font-main);">
                Déconnecter
            </button>
        </form>
    </div>
    @endif

    {{-- Security notice --}}
    <div style="background:rgba(59,130,246,0.07);border:1px solid rgba(59,130,246,0.2);border-radius:10px;padding:12px 1rem;margin-bottom:1.5rem;font-size:12px;color:var(--c-muted);">
        🔒 <strong style="color:var(--c-text);">Sécurité :</strong> Vos clés API sont chiffrées (AES-256) avant d'être stockées. Utilisez des clés en lecture seule quand possible. TradePro ne passe jamais d'ordres sans votre action.
    </div>

    {{-- Broker form --}}
    <div class="card">
        <h2 style="font-size:15px;font-weight:600;margin-bottom:1.25rem;">Connecter un broker</h2>

        <form method="POST" action="{{ route('broker.connect') }}">
            @csrf

            {{-- Broker selector --}}
            <div style="margin-bottom:1rem;">
                <label class="form-label">Choisissez votre broker *</label>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;" id="broker-selector">
                    @foreach([
                        ['demo',    '🎮', 'Mode Démo',    'Données simulées, parfait pour tester'],
                        ['binance', '🟡', 'Binance',       'Crypto - Spots & Futures'],
                        ['bybit',   '🔵', 'Bybit',         'Crypto - Derivatives'],
                        ['coinbase','🔵', 'Coinbase Pro',  'Crypto - US & Canada'],
                        ['kraken',  '🟣', 'Kraken',        'Crypto - Europe'],
                        ['alpaca',  '🦙', 'Alpaca',        'Actions US - Commission 0'],
                    ] as [$val, $icon, $name, $desc])
                    <label style="cursor:pointer;">
                        <input type="radio" name="broker" value="{{ $val }}" {{ old('broker', $user->broker ?? 'demo') === $val ? 'checked' : '' }}
                               style="display:none;" onchange="showApiFields('{{ $val }}')">
                        <div class="broker-card {{ old('broker', $user->broker ?? 'demo') === $val ? 'selected' : '' }}"
                             data-broker="{{ $val }}"
                             style="border:1px solid var(--c-border);border-radius:9px;padding:10px 12px;transition:all 0.15s;">
                            <div style="font-size:16px;margin-bottom:4px;">{{ $icon }}</div>
                            <div style="font-size:13px;font-weight:600;">{{ $name }}</div>
                            <div style="font-size:11px;color:var(--c-muted);">{{ $desc }}</div>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- API Fields --}}
            <div id="api-fields" style="{{ old('broker', $user->broker ?? 'demo') === 'demo' ? 'display:none;' : '' }}">
                <div style="margin-bottom:12px;">
                    <label class="form-label">API Key *</label>
                    <input type="text" name="api_key" class="form-input" placeholder="Votre clé API publique" autocomplete="off">
                    @error('api_key')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label">Secret Key *</label>
                    <input type="password" name="api_secret" class="form-input" placeholder="Votre clé secrète" autocomplete="off">
                    @error('api_secret')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                </div>

                {{-- Passphrase uniquement Coinbase --}}
                <div id="passphrase-field" style="display:none;margin-bottom:12px;">
                    <label class="form-label">Passphrase (Coinbase uniquement)</label>
                    <input type="password" name="passphrase" class="form-input" placeholder="Passphrase Coinbase Pro" autocomplete="off">
                </div>

                {{-- Guide par broker --}}
                <div id="api-guide" style="background:var(--c-bg);border:1px solid var(--c-border);border-radius:8px;padding:12px;font-size:12px;color:var(--c-muted);margin-bottom:12px;"></div>
            </div>

            <button type="submit" class="btn-primary" style="width:100%;padding:10px;">
                Connecter et synchroniser
            </button>
        </form>
    </div>

    {{-- Instructions générales --}}
    <div class="card" style="margin-top:12px;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:12px;">Comment obtenir vos clés API</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            @foreach([
                ['Binance', 'Mon Compte → Gestion API → Créer API → Cocher "Lecture seule"', 'https://binance.com'],
                ['Bybit', 'Mon Compte → Clés API → Créer Clé → Permissions: Read-Only', 'https://bybit.com'],
                ['Coinbase Pro', 'Paramètres → API → Nouvelle clé API → View', 'https://pro.coinbase.com'],
                ['Alpaca', 'Paper Trading → Clés API → Generate New Key', 'https://alpaca.markets'],
            ] as [$name, $steps, $url])
            <div style="border:1px solid var(--c-border);border-radius:8px;padding:10px 12px;">
                <div style="font-weight:600;font-size:13px;margin-bottom:4px;">{{ $name }}</div>
                <div style="font-size:11px;color:var(--c-muted);line-height:1.5;">{{ $steps }}</div>
                <a href="{{ $url }}" target="_blank" style="font-size:11px;color:var(--c-accent);margin-top:4px;display:inline-block;">Aller sur le site →</a>
            </div>
            @endforeach
        </div>
    </div>
</div>

<style>
.broker-card:hover { border-color: var(--c-accent) !important; }
.broker-card.selected { border-color: var(--c-accent) !important; background: rgba(0,212,161,0.06); }
</style>

<script>
const guides = {
    binance:  'Allez sur Binance → Mon Compte → Gestion API → Créer API. Activez uniquement "Lire les informations du compte".',
    bybit:    'Allez sur Bybit → Compte → Clés API → Créer. Sélectionnez "Read-Only" pour la sécurité.',
    coinbase: 'Sur Coinbase Pro: Paramètres → Profil → Clés API. Choisissez permission "View" uniquement.',
    alpaca:   'Créez un compte Alpaca → Paper Trading Dashboard → API Keys → Generate. Utilisez le mode Paper d\'abord.',
    kraken:   'Kraken → Sécurité → API → Créer Clé. Permissions: Query Funds + Query Open/Closed Orders.',
};

function showApiFields(broker) {
    const fields = document.getElementById('api-fields');
    const passphrase = document.getElementById('passphrase-field');
    const guide = document.getElementById('api-guide');

    fields.style.display = broker === 'demo' ? 'none' : 'block';
    passphrase.style.display = broker === 'coinbase' ? 'block' : 'none';
    guide.textContent = guides[broker] || '';

    document.querySelectorAll('.broker-card').forEach(c => {
        c.classList.toggle('selected', c.dataset.broker === broker);
    });
}

document.querySelectorAll('input[name="broker"]').forEach(radio => {
    radio.parentElement.querySelector('.broker-card').addEventListener('click', function() {
        const input = this.closest('label').querySelector('input');
        input.checked = true;
        showApiFields(input.value);
    });
});
</script>
@endsection
