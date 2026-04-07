<!DOCTYPE html>
<html lang="fr" class="dark" id="html-root">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié — TradePro</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root { --c-bg:#07090f;--c-surface:#0e1117;--c-border:rgba(255,255,255,0.07);--c-accent:#00d4a1;--c-text:#f1f5f9;--c-muted:#64748b;--c-red:#ef4444; }
        html.light { --c-bg:#f0f4f8;--c-surface:#fff;--c-border:rgba(0,0,0,0.08);--c-accent:#0ea57c;--c-text:#0f172a; }
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:'Space Grotesk',sans-serif;background:var(--c-bg);color:var(--c-text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;}
        .form-label{display:block;font-size:12px;color:var(--c-muted);margin-bottom:5px;}
        .form-input{width:100%;background:var(--c-bg);border:1px solid var(--c-border);border-radius:8px;padding:10px 13px;color:var(--c-text);font-size:14px;font-family:'Space Grotesk',sans-serif;outline:none;transition:border-color 0.15s;}
        .form-input:focus{border-color:var(--c-accent);}
    </style>
</head>
<body>
    <div style="width:100%;max-width:400px;">
        <div style="text-align:center;margin-bottom:2rem;">
            <a href="{{ route('login') }}" style="font-size:17px;font-weight:700;color:var(--c-text);text-decoration:none;">TradePro</a>
            <h1 style="font-size:20px;font-weight:700;margin-top:16px;">Mot de passe oublié</h1>
            <p style="font-size:13px;color:var(--c-muted);margin-top:6px;">Entrez votre email pour recevoir un lien de réinitialisation.</p>
        </div>

        @if(session('status'))
        <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.25);border-radius:8px;padding:10px 14px;font-size:13px;color:#10b981;margin-bottom:16px;">
            {{ session('status') }}
        </div>
        @endif

        <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:14px;padding:2rem;">
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div style="margin-bottom:16px;">
                    <label class="form-label">Adresse email</label>
                    <input type="email" name="email" class="form-input" value="{{ old('email') }}" required autofocus placeholder="vous@exemple.com">
                    @error('email')<div style="color:var(--c-red);font-size:11px;margin-top:3px;">{{ $message }}</div>@enderror
                </div>
                <button type="submit" style="width:100%;padding:11px;background:var(--c-accent);border:none;border-radius:9px;color:#fff;font-size:14px;font-weight:600;cursor:pointer;font-family:'Space Grotesk',sans-serif;">
                    Envoyer le lien
                </button>
            </form>
            <p style="text-align:center;font-size:13px;color:var(--c-muted);margin-top:16px;">
                <a href="{{ route('login') }}" style="color:var(--c-accent);text-decoration:none;">← Retour à la connexion</a>
            </p>
        </div>
    </div>
    <script>
        const s=localStorage.getItem('theme')||'dark';
        if(s==='light')document.getElementById('html-root').classList.replace('dark','light');
    </script>
</body>
</html>
