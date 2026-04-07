<!DOCTYPE html>
<html lang="fr" class="dark" id="html-root">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — TradePro</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--c-bg:#07090f;--c-surface:#0e1117;--c-card:#141821;--c-border:rgba(255,255,255,0.07);--c-accent:#00d4a1;--c-green:#10b981;--c-red:#ef4444;--c-text:#f1f5f9;--c-muted:#64748b;--font:'Space Grotesk',sans-serif}
html.light{--c-bg:#f0f4f8;--c-surface:#fff;--c-card:#fff;--c-border:rgba(0,0,0,0.08);--c-accent:#0ea57c;--c-green:#059669;--c-red:#dc2626;--c-text:#0f172a;--c-muted:#64748b}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font);background:var(--c-bg);color:var(--c-text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1rem}
.wrap{width:100%;max-width:420px}
.logo{text-align:center;margin-bottom:2rem}
.logo-mark{width:48px;height:48px;border-radius:14px;background:var(--c-accent);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;color:#fff;margin:0 auto 10px}
.card{background:var(--c-card);border:1px solid var(--c-border);border-radius:16px;padding:2rem}
.fg{margin-bottom:1rem}
label{display:block;font-size:12px;color:var(--c-muted);margin-bottom:5px;font-weight:500}
input[type=email],input[type=password],input[type=text]{width:100%;background:var(--c-bg);border:1px solid var(--c-border);border-radius:9px;padding:10px 14px;color:var(--c-text);font-size:14px;font-family:var(--font);outline:none;transition:border-color .15s}
input:focus{border-color:var(--c-accent)}
.btn{width:100%;padding:11px;border-radius:9px;border:none;background:var(--c-accent);color:#fff;font-size:14px;font-weight:600;cursor:pointer;font-family:var(--font);transition:opacity .15s;margin-top:4px}
.btn:hover{opacity:.88}
.err{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:8px;padding:10px 12px;font-size:12px;color:var(--c-red);margin-bottom:1rem}
.link{color:var(--c-accent);text-decoration:none;font-size:13px}
.tbtn{position:fixed;top:16px;right:16px;background:var(--c-card);border:1px solid var(--c-border);color:var(--c-muted);padding:6px 12px;border-radius:8px;font-size:12px;cursor:pointer;font-family:var(--font)}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}
.dot{width:7px;height:7px;border-radius:50%;background:var(--c-accent);display:inline-block;animation:pulse 2s infinite;margin-right:4px}
</style>
</head>
<body>
<button class="tbtn" onclick="toggleTheme()" id="tbtn">☀ Clair</button>
<div class="wrap">
  <div class="logo">
    <div class="logo-mark">T</div>
    <h1 style="font-size:22px;font-weight:700;letter-spacing:-0.5px;"><span class="dot"></span>TradePro</h1>
    <p style="font-size:13px;color:var(--c-muted);margin-top:3px;">Votre journal de trading intelligent</p>
  </div>
  <div class="card">
    <h2 style="font-size:16px;font-weight:600;margin-bottom:1.25rem;">Connexion</h2>
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    @if(session('status'))<div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:8px;padding:10px 12px;font-size:12px;color:var(--c-green);margin-bottom:1rem;">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('login') }}">
      @csrf
      <div class="fg"><label>E-mail</label><input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="vous@example.com"></div>
      <div class="fg"><label>Mot de passe</label><input type="password" name="password" required placeholder="••••••••"></div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;color:var(--c-muted);"><input type="checkbox" name="remember" style="width:auto;accent-color:var(--c-accent);"> Se souvenir</label>
        @if(Route::has('password.request'))<a href="{{ route('password.request') }}" class="link">Mot de passe oublié ?</a>@endif
      </div>
      <button type="submit" class="btn">Se connecter →</button>
    </form>
    @if(Route::has('register'))
    <p style="text-align:center;font-size:13px;color:var(--c-muted);margin-top:1.25rem;">Pas de compte ? <a href="{{ route('register') }}" class="link" style="font-weight:600;">S'inscrire</a></p>
    @endif
  </div>
</div>
<script>
const saved=localStorage.getItem('theme')||'dark';
if(saved==='light'){document.getElementById('html-root').classList.replace('dark','light');document.getElementById('tbtn').textContent='☾ Sombre';}
function toggleTheme(){const h=document.getElementById('html-root'),b=document.getElementById('tbtn');if(h.classList.contains('dark')){h.classList.replace('dark','light');b.textContent='☾ Sombre';localStorage.setItem('theme','light');}else{h.classList.replace('light','dark');b.textContent='☀ Clair';localStorage.setItem('theme','dark');}}
</script>
</body>
</html>
