<!DOCTYPE html>
<html lang="fr" class="dark" id="html-root">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inscription — TradePro</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--c-bg:#07090f;--c-card:#141821;--c-border:rgba(255,255,255,0.07);--c-accent:#00d4a1;--c-green:#10b981;--c-red:#ef4444;--c-text:#f1f5f9;--c-muted:#64748b;--font:'Space Grotesk',sans-serif}
html.light{--c-bg:#f0f4f8;--c-card:#fff;--c-border:rgba(0,0,0,0.08);--c-accent:#0ea57c;--c-green:#059669;--c-red:#dc2626;--c-text:#0f172a;--c-muted:#64748b}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font);background:var(--c-bg);color:var(--c-text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1rem}
.wrap{width:100%;max-width:440px}
.card{background:var(--c-card);border:1px solid var(--c-border);border-radius:16px;padding:2rem}
.fg{margin-bottom:1rem}
label{display:block;font-size:12px;color:var(--c-muted);margin-bottom:5px;font-weight:500}
input[type=text],input[type=email],input[type=password]{width:100%;background:var(--c-bg);border:1px solid var(--c-border);border-radius:9px;padding:10px 14px;color:var(--c-text);font-size:14px;font-family:var(--font);outline:none;transition:border-color .15s}
input:focus{border-color:var(--c-accent)}
.btn{width:100%;padding:11px;border-radius:9px;border:none;background:var(--c-accent);color:#fff;font-size:14px;font-weight:600;cursor:pointer;font-family:var(--font)}
.btn:hover{opacity:.88}
.err-field{font-size:11px;color:var(--c-red);margin-top:3px}
.link{color:var(--c-accent);text-decoration:none}
.tbtn{position:fixed;top:16px;right:16px;background:var(--c-card);border:1px solid var(--c-border);color:var(--c-muted);padding:6px 12px;border-radius:8px;font-size:12px;cursor:pointer;font-family:var(--font)}
</style>
</head>
<body>
<button class="tbtn" onclick="toggleTheme()" id="tbtn">☀ Clair</button>
<div class="wrap">
  <div style="text-align:center;margin-bottom:1.5rem;">
    <div style="width:44px;height:44px;border-radius:12px;background:var(--c-accent);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;color:#fff;margin:0 auto 8px">T</div>
    <h1 style="font-size:20px;font-weight:700;letter-spacing:-0.5px;">TradePro</h1>
    <p style="font-size:13px;color:var(--c-muted);margin-top:3px;">Créez votre compte gratuit</p>
  </div>
  <div class="card">
    <h2 style="font-size:15px;font-weight:600;margin-bottom:1.25rem;">Inscription</h2>
    <form method="POST" action="{{ route('register') }}">
      @csrf
      <div class="fg">
        <label>Nom complet</label>
        <input type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Jean Dupont">
        @error('name')<div class="err-field">{{ $message }}</div>@enderror
      </div>
      <div class="fg">
        <label>Adresse e-mail</label>
        <input type="email" name="email" value="{{ old('email') }}" required placeholder="vous@example.com">
        @error('email')<div class="err-field">{{ $message }}</div>@enderror
      </div>
      <div class="fg">
        <label>Mot de passe</label>
        <input type="password" name="password" required placeholder="Min. 8 caractères">
        @error('password')<div class="err-field">{{ $message }}</div>@enderror
      </div>
      <div class="fg">
        <label>Confirmer le mot de passe</label>
        <input type="password" name="password_confirmation" required placeholder="••••••••">
      </div>
      <button type="submit" class="btn" style="margin-top:4px;">Créer mon compte →</button>
    </form>
    <p style="text-align:center;font-size:13px;color:var(--c-muted);margin-top:1.25rem;">Déjà un compte ? <a href="{{ route('login') }}" class="link" style="font-weight:600;">Se connecter</a></p>
  </div>
  <p style="text-align:center;font-size:11px;color:var(--c-muted);margin-top:1rem;">En vous inscrivant, vous acceptez nos conditions d'utilisation.</p>
</div>
<script>
const saved=localStorage.getItem('theme')||'dark';
if(saved==='light'){document.getElementById('html-root').classList.replace('dark','light');document.getElementById('tbtn').textContent='☾ Sombre';}
function toggleTheme(){const h=document.getElementById('html-root'),b=document.getElementById('tbtn');if(h.classList.contains('dark')){h.classList.replace('dark','light');b.textContent='☾ Sombre';localStorage.setItem('theme','light');}else{h.classList.replace('light','dark');b.textContent='☀ Clair';localStorage.setItem('theme','dark');}}
</script>
</body>
</html>
