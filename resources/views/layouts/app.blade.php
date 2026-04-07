<!DOCTYPE html>
<html lang="fr" class="dark" id="html-root">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — TradePro</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --c-bg:       #07090f;
            --c-surface:  #0e1117;
            --c-card:     #141821;
            --c-border:   rgba(255,255,255,0.07);
            --c-accent:   #00d4a1;
            --c-blue:     #3b82f6;
            --c-green:    #10b981;
            --c-red:      #ef4444;
            --c-amber:    #f59e0b;
            --c-text:     #f1f5f9;
            --c-muted:    #64748b;
            --font-main:  'Space Grotesk', sans-serif;
            --font-mono:  'JetBrains Mono', monospace;
        }
        html.light {
            --c-bg:      #f0f4f8;
            --c-surface: #ffffff;
            --c-card:    #ffffff;
            --c-border:  rgba(0,0,0,0.08);
            --c-accent:  #0ea57c;
            --c-blue:    #2563eb;
            --c-green:   #059669;
            --c-red:     #dc2626;
            --c-amber:   #d97706;
            --c-text:    #0f172a;
            --c-muted:   #64748b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--font-main);
            background: var(--c-bg);
            color: var(--c-text);
            min-height: 100vh;
            font-size: 14px;
            line-height: 1.5;
            transition: background 0.3s, color 0.3s;
        }
        .mono { font-family: var(--font-mono); }
        .text-green  { color: var(--c-green); }
        .text-red    { color: var(--c-red); }
        .text-muted  { color: var(--c-muted); }
        .text-accent { color: var(--c-accent); }
    </style>
</head>
<body>

    {{-- Navigation principale --}}
    <nav style="background:var(--c-surface);border-bottom:1px solid var(--c-border);padding:0 1.5rem;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:200;">

        {{-- Logo --}}
        <a href="{{ route('dashboard') }}" style="font-size:17px;font-weight:700;color:var(--c-text);text-decoration:none;display:flex;align-items:center;gap:8px;letter-spacing:-0.5px;">
            <span style="width:8px;height:8px;border-radius:50%;background:var(--c-accent);animation:pulse 2s infinite;"></span>
            TradePro
        </a>

        {{-- Nav links --}}
        <div style="display:flex;align-items:center;gap:4px;">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('trades.index') }}" class="nav-link {{ request()->routeIs('trades.*') ? 'active' : '' }}">Trades</a>
            <a href="{{ route('broker.settings') }}" class="nav-link {{ request()->routeIs('broker.*') ? 'active' : '' }}">
                Broker
                @if(auth()->user()->broker_connected)
                    <span style="width:6px;height:6px;border-radius:50%;background:var(--c-green);display:inline-block;margin-left:4px;"></span>
                @else
                    <span style="width:6px;height:6px;border-radius:50%;background:var(--c-red);display:inline-block;margin-left:4px;"></span>
                @endif
            </a>
        </div>

        {{-- Actions --}}
        <div style="display:flex;align-items:center;gap:10px;">
            {{-- Sync btn --}}
            <form method="POST" action="{{ route('dashboard.sync') }}" style="display:inline;">
                @csrf
                <button type="submit" style="background:rgba(0,212,161,0.1);border:1px solid rgba(0,212,161,0.3);color:var(--c-accent);padding:5px 12px;border-radius:8px;font-size:12px;cursor:pointer;font-family:var(--font-main);font-weight:500;">
                    ↻ Sync
                </button>
            </form>

            {{-- Theme toggle --}}
            <button onclick="toggleTheme()" id="theme-btn" style="background:var(--c-card);border:1px solid var(--c-border);color:var(--c-muted);padding:5px 12px;border-radius:8px;font-size:12px;cursor:pointer;font-family:var(--font-main);">
                ☾ Dark
            </button>

            {{-- User menu --}}
            <div style="position:relative;" id="user-menu-wrapper">
                <button onclick="toggleMenu()" style="background:var(--c-accent);border:none;width:32px;height:32px;border-radius:50%;color:white;font-weight:700;cursor:pointer;font-size:13px;">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </button>
                <div id="user-menu" style="display:none;position:absolute;right:0;top:40px;background:var(--c-card);border:1px solid var(--c-border);border-radius:10px;padding:6px;min-width:180px;z-index:300;">
                    <div style="padding:8px 10px;font-size:12px;color:var(--c-muted);border-bottom:1px solid var(--c-border);margin-bottom:4px;">
                        {{ auth()->user()->email }}
                    </div>
                    <a href="{{ route('profile.edit') }}" style="display:block;padding:7px 10px;font-size:13px;color:var(--c-text);text-decoration:none;border-radius:6px;" onmouseover="this.style.background='rgba(255,255,255,0.04)'" onmouseout="this.style.background=''">Profil</a>
                    <a href="{{ route('broker.settings') }}" style="display:block;padding:7px 10px;font-size:13px;color:var(--c-text);text-decoration:none;border-radius:6px;" onmouseover="this.style.background='rgba(255,255,255,0.04)'" onmouseout="this.style.background=''">Paramètres Broker</a>
                    <div style="border-top:1px solid var(--c-border);margin-top:4px;padding-top:4px;">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" style="width:100%;text-align:left;padding:7px 10px;font-size:13px;color:var(--c-red);background:none;border:none;cursor:pointer;border-radius:6px;font-family:var(--font-main);">
                                Déconnexion
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    {{-- Ticker strip --}}
    <div style="background:var(--c-surface);border-bottom:1px solid var(--c-border);padding:5px 1.5rem;overflow:hidden;font-size:11px;white-space:nowrap;">
        <span style="display:inline-flex;gap:24px;animation:scroll 40s linear infinite;" id="ticker">
            @foreach([
                ['BTC/USDT','$67,842','2.14',true],['ETH/USDT','$3,521','1.87',true],
                ['SOL/USDT','$182','0.63',false],['BNB/USDT','$421','0.94',true],
                ['NVDA','$876','3.11',true],['AAPL','$213','-0.48',false],
                ['TSLA','$174','1.43',false],['XAU','$2,318','0.45',true],
            ] as [$name, $price, $pct, $up])
            <span style="display:inline-flex;align-items:center;gap:6px;">
                <strong style="color:var(--c-text);">{{ $name }}</strong>
                <span style="color:var(--c-muted);">{{ $price }}</span>
                <span style="color:{{ $up ? 'var(--c-green)' : 'var(--c-red)' }};">{{ $up ? '▲' : '▼' }} {{ $pct }}%</span>
            </span>
            @endforeach
        </span>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
    <div style="background:rgba(16,185,129,0.1);border-bottom:1px solid rgba(16,185,129,0.3);padding:10px 1.5rem;font-size:13px;color:var(--c-green);display:flex;align-items:center;gap:8px;">
        ✓ {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div style="background:rgba(239,68,68,0.1);border-bottom:1px solid rgba(239,68,68,0.3);padding:10px 1.5rem;font-size:13px;color:var(--c-red);display:flex;align-items:center;gap:8px;">
        ✕ {{ session('error') }}
    </div>
    @endif

    {{-- Main content --}}
    <main style="max-width:1440px;margin:0 auto;padding:1.5rem;">
        @yield('content')
    </main>

    <style>
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.4)} }
        @keyframes scroll { from{transform:translateX(0)} to{transform:translateX(-50%)} }
        .nav-link {
            padding: 5px 12px;
            border-radius: 7px;
            color: var(--c-muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.15s;
            display: inline-flex;
            align-items: center;
        }
        .nav-link:hover { color: var(--c-text); background: rgba(255,255,255,0.04); }
        .nav-link.active { color: var(--c-text); background: rgba(255,255,255,0.06); }
        .card {
            background: var(--c-card);
            border: 1px solid var(--c-border);
            border-radius: 12px;
            padding: 1.25rem;
        }
        .btn-primary {
            background: var(--c-accent);
            color: #fff;
            border: none;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            font-family: var(--font-main);
            transition: opacity 0.15s, transform 0.15s;
        }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); }
        .form-input {
            width: 100%;
            background: var(--c-bg);
            border: 1px solid var(--c-border);
            border-radius: 8px;
            padding: 9px 12px;
            color: var(--c-text);
            font-size: 13px;
            font-family: var(--font-main);
            outline: none;
            transition: border-color 0.15s;
        }
        .form-input:focus { border-color: var(--c-accent); }
        .form-label { font-size: 12px; color: var(--c-muted); margin-bottom: 5px; display: block; }
    </style>

    <script>
        // Theme
        const saved = localStorage.getItem('theme') || 'dark';
        if (saved === 'light') {
            document.getElementById('html-root').classList.replace('dark', 'light');
            document.getElementById('theme-btn').textContent = '☀ Light';
        }

        function toggleTheme() {
            const html = document.getElementById('html-root');
            const btn  = document.getElementById('theme-btn');
            if (html.classList.contains('dark')) {
                html.classList.replace('dark', 'light');
                btn.textContent = '☀ Light';
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.replace('light', 'dark');
                btn.textContent = '☾ Dark';
                localStorage.setItem('theme', 'dark');
            }
        }

        function toggleMenu() {
            const m = document.getElementById('user-menu');
            m.style.display = m.style.display === 'none' ? 'block' : 'none';
        }

        document.addEventListener('click', function(e) {
            if (!document.getElementById('user-menu-wrapper').contains(e.target)) {
                document.getElementById('user-menu').style.display = 'none';
            }
        });
    </script>

    @yield('scripts')
</body>
</html>
