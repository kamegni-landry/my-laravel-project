@extends('layouts.app')
@section('title', 'Connexion Broker')

@section('content')
<div style="max-width:680px;margin:0 auto;">

    <h1 style="font-size:20px;font-weight:700;margin-bottom:4px;">Connexion Broker</h1>
    <p style="font-size:13px;color:var(--c-muted);margin-bottom:1.5rem;">Liez votre compte de trading réel pour synchroniser vos trades automatiquement.</p>

    {{-- Contact Section --}}
    <div class="card" style="background: linear-gradient(135deg, rgba(34,197,94,0.05) 0%, rgba(59,130,246,0.05) 100%); border: 1px solid rgba(34,197,94,0.2); margin-bottom: 1.5rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h3 style="font-size:14px;font-weight:600;color:var(--c-text);margin-bottom:4px;">Besoin d'aide pour connecter votre broker ?</h3>
                <p style="font-size:12px;color:var(--c-muted);">Notre équipe est disponible pour vous assister dans chaque étape.</p>
            </div>
            <div style="display: flex; gap: 8px; flex-shrink: 0;">
                <a href="{{ route('whatsapp') }}" target="_blank" rel="noopener" class="btn-primary" style="background: #25D366; border-color: #25D366; padding: 8px 16px; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                    <svg style="width: 16px; height: 16px;" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.272-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a9.87 9.87 0 00-4.86 1.326l-.348.203-.36-.094c-1.262-.329-2.445-.842-3.476-1.529L0 5.597l1.38 4.563c-.312 1.148-.571 2.37-.571 3.636 0 5.195 4.409 9.153 9.816 9.153 2.488 0 4.829-.778 6.783-2.25l.322-.231.36.095c1.278.335 2.466.856 3.507 1.542l2.655 1.872-1.466-4.811c.356-1.175.615-2.41.615-3.685 0-5.195-4.409-9.153-9.816-9.153z"/>
                    </svg>
                    WhatsApp
                </a>
                <a href="{{ route('contact.show') }}" class="btn-primary" style="padding: 8px 16px; font-size: 13px; text-decoration: none; white-space: nowrap;">
                    Formulaire
                </a>
            </div>
        </div>
    </div>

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
                        ['hfm',     '📊', 'HFM',           'Forex & Crypto - MT4/MT5'],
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

                {{-- CRYPTO BROKERS (Binance, Bybit, Coinbase, Kraken, Alpaca) --}}
                <div id="crypto-fields" style="{{ in_array(old('broker', $user->broker ?? 'demo'), ['binance','bybit','coinbase','kraken','alpaca']) ? '' : 'display:none;' }}">
                    <div style="margin-bottom:12px;">
                        <label class="form-label">API Key *</label>
                        <input type="text" name="api_key" class="form-input" placeholder="Votre clé API publique" autocomplete="off" value="{{ old('api_key') }}">
                        @error('api_key')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="form-label">Secret Key *</label>
                        <input type="password" name="api_secret" class="form-input" placeholder="Votre clé secrète" autocomplete="off" value="{{ old('api_secret') }}">
                        @error('api_secret')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                    </div>

                    {{-- Passphrase uniquement Coinbase --}}
                    <div id="passphrase-field" style="display:none;margin-bottom:12px;">
                        <label class="form-label">Passphrase (Coinbase uniquement)</label>
                        <input type="password" name="passphrase" class="form-input" placeholder="Passphrase Coinbase Pro" autocomplete="off" value="{{ old('passphrase') }}">
                    </div>
                </div>

                {{-- HFM FIELDS (MetaApi) --}}
                <div id="hfm-fields" style="display:none;">
                    <div style="margin-bottom:16px;background:rgba(59,130,246,0.07);border:1px solid rgba(59,130,246,0.2);border-radius:8px;padding:12px;font-size:12px;color:var(--c-muted);">
                        ℹ️ <strong style="color:var(--c-text);">HFM utilise MetaTrader</strong> — La connexion passe par
                        <a href="https://metaapi.cloud" target="_blank" style="color:var(--c-accent);">MetaApi.cloud</a>
                        (gratuit pour 1 compte MT). Vos identifiants ne sont jamais envoyés directement à notre serveur.
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="form-label">MetaApi Token *</label>
                        <input type="password" name="api_key" class="form-input"
                               placeholder="eyJhbGciOiJSUzUxMiIsInR5cCI6..."
                               autocomplete="off" value="{{ old('api_key') }}">
                        <div style="font-size:11px;color:var(--c-muted);margin-top:3px;">
                            Trouvez-le dans MetaApi dashboard → icône profil (en haut à droite) → API Token
                        </div>
                        @error('api_key')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="form-label">MetaApi Account ID *</label>
                        <input type="text" name="api_secret" class="form-input"
                               placeholder="e8867e25-fb3d-4a84-..."
                               autocomplete="off" value="{{ old('api_secret') }}">
                        <div style="font-size:11px;color:var(--c-muted);margin-top:3px;">
                            Dans MetaApi → MetaTrader Accounts → cliquez sur votre compte → copiez l'ID
                        </div>
                        @error('api_secret')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="form-label">Historique à importer</label>
                        <select name="sync_days" class="form-input" style="width:100%;">
                            <option value="30">30 derniers jours</option>
                            <option value="90" selected>3 derniers mois (Recommandé)</option>
                            <option value="180">6 derniers mois</option>
                            <option value="365">12 derniers mois</option>
                        </select>
                    </div>

                    <div style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.25);border-radius:8px;padding:10px 12px;font-size:12px;color:var(--c-muted);margin-bottom:12px;">
                        🔒 <strong style="color:var(--c-text);">Sécurité :</strong> Utilisez le <strong>mot de passe investisseur</strong> (lecture seule) dans MetaApi, pas votre mot de passe principal. Cela empêche toute action de trading depuis notre app.
                    </div>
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

    {{-- HFM Setup Instructions --}}
    <div id="hfm-instructions" style="display:none;margin-top:12px;">
        <div class="card">
            <h3 style="font-size:14px;font-weight:600;margin-bottom:12px;">Étapes pour configurer HFM via MetaApi</h3>

            <div style="margin-bottom:16px;">
                <div style="font-size:13px;font-weight:700;margin-bottom:8px;display:flex;align-items:center;gap:8px;">
                    <span style="width:22px;height:22px;border-radius:50%;background:var(--c-accent);color:#fff;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:700;">1</span>
                    Créer un compte MetaApi et ajouter votre compte HFM
                </div>
                <ol style="font-size:12px;color:var(--c-muted);line-height:2;padding-left:2rem;margin-left:0;">
                    <li>Allez sur <a href="https://metaapi.cloud" target="_blank" style="color:var(--c-accent);">metaapi.cloud</a> → créez un compte gratuit</li>
                    <li>Dashboard MetaApi → <strong style="color:var(--c-text);">MetaTrader Accounts</strong> → <strong style="color:var(--c-text);">Add account</strong></li>
                    <li>Entrez votre login HFM, mot de passe <strong style="color:var(--c-text);">investisseur</strong>, et le serveur HFM</li>
                    <li>L'application vous confirmera la connexion</li>
                </ol>
                <div style="background:var(--c-bg);border:1px solid var(--c-border);border-radius:8px;padding:10px 12px;font-size:11px;color:var(--c-muted);margin-top:8px;">
                    <strong style="color:var(--c-text);">Où trouver le serveur HFM ?</strong><br>
                    Ouvrez MT4/MT5 → <em>Fichier → Se connecter au compte de trading</em> → voir le nom du serveur (ex: <em>HFMarketsGlobal-Live5</em>)
                </div>
            </div>

            <div style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.25);border-radius:8px;padding:12px;font-size:12px;color:var(--c-muted);">
                🔐 <strong style="color:var(--c-text);">Conseil de sécurité :</strong> Utilisez TOUJOURS le <strong>mot de passe investisseur</strong> (lecture seule) de HFM dans MetaApi, pas votre mot de passe de trading.
                <a href="https://hfm.com" target="_blank" style="color:var(--c-accent);">Gérer vos mots de passe HFM →</a>
            </div>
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
    const cryptoFields = document.getElementById('crypto-fields');
    const hfmFields = document.getElementById('hfm-fields');
    const hfmInstructions = document.getElementById('hfm-instructions');
    const passphrase = document.getElementById('passphrase-field');
    const guide = document.getElementById('api-guide');

    // Show/hide fields container
    fields.style.display = broker === 'demo' ? 'none' : 'block';

    // Show/hide specific field types
    cryptoFields.style.display = ['binance','bybit','coinbase','kraken','alpaca'].includes(broker) ? 'block' : 'none';
    hfmFields.style.display = broker === 'hfm' ? 'block' : 'none';
    hfmInstructions.style.display = broker === 'hfm' ? 'block' : 'none';

    // Hide passphrase by default
    passphrase.style.display = broker === 'coinbase' ? 'block' : 'none';

    // Show guide text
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
