@extends('layouts.app')
@section('title','Mon Profil')
@section('content')
<div style="max-width:600px;margin:0 auto;">
  <h1 style="font-size:20px;font-weight:700;margin-bottom:1.5rem;">Mon Profil</h1>

  @if(session('status'))
  <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:10px;padding:10px 14px;font-size:13px;color:var(--c-green);margin-bottom:1rem;">✓ {{ session('status') }}</div>
  @endif

  <div class="card" style="margin-bottom:1rem;">
    <h2 style="font-size:14px;font-weight:600;margin-bottom:1.25rem;">Informations personnelles</h2>
    <form method="POST" action="{{ route('profile.update') }}">
      @csrf @method('PATCH')
      <div style="margin-bottom:12px;"><label class="form-label">Nom</label><input type="text" name="name" class="form-input" value="{{ old('name',$user->name) }}" required></div>
      <div style="margin-bottom:12px;"><label class="form-label">E-mail</label><input type="email" name="email" class="form-input" value="{{ old('email',$user->email) }}" required></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
        <div>
          <label class="form-label">Devise</label>
          <select name="currency" class="form-input">
            @foreach(['USD'=>'USD ($)','EUR'=>'EUR (€)','GBP'=>'GBP (£)','XAF'=>'XAF (FCFA)'] as $v=>$l)
            <option value="{{ $v }}" {{ $user->currency===$v?'selected':'' }}>{{ $l }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label">Fuseau horaire</label>
          <select name="timezone" class="form-input">
            @foreach(['Africa/Douala','Europe/Paris','America/New_York','Asia/Tokyo','UTC'] as $tz)
            <option value="{{ $tz }}" {{ $user->timezone===$tz?'selected':'' }}>{{ $tz }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <button type="submit" class="btn-primary">Enregistrer les modifications</button>
    </form>
  </div>

  <div class="card" style="border-color:rgba(239,68,68,0.2);">
    <h2 style="font-size:14px;font-weight:600;margin-bottom:6px;color:var(--c-red);">Zone de danger</h2>
    <p style="font-size:12px;color:var(--c-muted);margin-bottom:1rem;">Supprimer définitivement votre compte et toutes vos données.</p>
    <form method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Êtes-vous sûr ? Cette action est irréversible.')">
      @csrf @method('DELETE')
      <div style="margin-bottom:12px;"><label class="form-label">Confirmez avec votre mot de passe</label><input type="password" name="password" class="form-input" placeholder="Votre mot de passe actuel" required></div>
      @error('password','userDeletion')<div style="color:var(--c-red);font-size:11px;margin-bottom:8px;">{{ $message }}</div>@enderror
      <button type="submit" style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:var(--c-red);padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer;font-family:var(--font-main);">Supprimer mon compte</button>
    </form>
  </div>
</div>
@endsection
