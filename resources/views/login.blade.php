<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PANDA — Sign in</title>
<link rel="icon" type="image/x-icon" href="{{ asset('images/pan-icon.ico') }}">
<link rel="manifest" href="{{ asset('manifest.json') }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
<meta name="theme-color" content="#1F5E42" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#5CA67F" media="(prefers-color-scheme: dark)">
{{-- Standalone two-panel sign-in page — styles inline, no app.css/Vite.
     Extends the concept with the app's data-theme override so the saved theme choice holds here too. --}}
<script>
  try{var t=localStorage.getItem('panda-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}
</script>
<style>
:root{
  --ground:#F6F7F4; --panel:#FFFFFF; --line:#DCE1D8; --input-bg:#FFFFFF;
  --ink:#1C221E; --ink-2:#4B564E; --ink-3:#6A746C; --placeholder:#757575;
  --accent:#1F5E42; --accent-ink:#FFFFFF; --accent-soft:#E3EEE7; --link:#1F5E42;
  --brand-bg:#1F5E42; --brand-ink:#FFFFFF; --brand-muted:#E3EEE7;
  --red:#B3402F;
}
@media (prefers-color-scheme: dark){
  :root:not([data-theme="light"]){
    --ground:#141915; --panel:#1B211C; --line:#2E3830; --input-bg:#141915;
    --ink:#E7ECE7; --ink-2:#A9B4AA; --ink-3:#8C978E; --placeholder:#8A948B;
    --accent:#5CA67F; --accent-ink:#0F1712; --accent-soft:#1F3328; --link:#7CC29C;
    --brand-bg:#16402E; --brand-ink:#FFFFFF; --brand-muted:#D3E6DA;
    --red:#D9705C;
  }
}
:root[data-theme="dark"]{
    --ground:#141915; --panel:#1B211C; --line:#2E3830; --input-bg:#141915;
    --ink:#E7ECE7; --ink-2:#A9B4AA; --ink-3:#8C978E; --placeholder:#8A948B;
    --accent:#5CA67F; --accent-ink:#0F1712; --accent-soft:#1F3328; --link:#7CC29C;
    --brand-bg:#16402E; --brand-ink:#FFFFFF; --brand-muted:#D3E6DA;
    --red:#D9705C;
}
*{box-sizing:border-box}
[hidden]{display:none!important} /* keep the hidden attribute authoritative over display classes */
body{margin:0;background:var(--ground);color:var(--ink);
  font:14px/1.5 "Segoe UI Variable Text","Segoe UI",-apple-system,"Helvetica Neue",sans-serif}

/* two panels: brand on the left, sign-in on the right */
.lp{display:flex;flex-wrap:wrap;min-height:max(640px,100vh)}
.lp-brand,.lp-main{flex:1 1 480px;min-width:0;padding:48px 56px;display:flex;flex-direction:column;justify-content:space-between}
.lp-brand{gap:48px;background-color:var(--brand-bg);color:var(--brand-ink);
  background-image:radial-gradient(ellipse 80% 48% at 0% 100%,rgba(92,166,127,.52) 0,transparent 100%)}
.lp-mark{display:flex;align-items:center;gap:12px;min-width:0}
.lp-mark-box{width:44px;height:44px;flex:none;display:flex;align-items:center;justify-content:center;background:#fff;border-radius:10px}
.lp-mark b{display:block;font-weight:700;font-size:20px;letter-spacing:-.01em}
.lp-mark small{display:block;font-size:13px;color:var(--brand-muted)}
.lp-brand-copy{max-width:440px}
.lp-brand-copy h2{margin:0 0 16px;font-weight:700;font-size:44px;line-height:1.1;letter-spacing:-.01em}
.lp-brand-copy p{margin:0;font-size:16px;line-height:1.55;color:var(--brand-muted)}
.lp-logo{height:48px;width:auto;max-width:100%;object-fit:contain;align-self:flex-start;flex:none}
.lp-main{gap:40px;background:var(--panel)}

.lp-top{display:flex;flex-wrap:wrap;justify-content:flex-end;align-items:center;gap:12px 20px;font-size:14px;color:var(--ink-3)}
.lp-top b{font-weight:600;color:var(--link)}
.lp-theme{display:inline-flex;gap:2px;padding:2px;border:1px solid var(--line);border-radius:10px;background:var(--input-bg)}
.lp-theme button{width:44px;height:40px;display:flex;align-items:center;justify-content:center;padding:0;border:0;
  border-radius:8px;cursor:pointer;background:transparent;color:var(--ink-3)}
.lp-theme button[aria-checked="true"]{background:var(--ink);color:var(--panel)}

.lp-body{width:100%;max-width:400px;align-self:center;display:flex;flex-direction:column;gap:28px}
.lp-body h1{margin:0 0 8px;font-weight:700;font-size:30px;line-height:1.2;letter-spacing:-.01em}
.lp-body > div > p{margin:0;font-size:15px;color:var(--ink-3)}
.card{display:flex;flex-direction:column;gap:20px;margin:0}
.field{display:flex;flex-direction:column;gap:8px}
.field label{font-size:14px;font-weight:600}
.field input{width:100%;min-width:0;height:48px;padding:0 14px;font:inherit;font-size:16px;color:var(--ink);
  background:var(--input-bg);border:1px solid var(--line);border-radius:8px;outline:none}
.field input::placeholder{color:var(--placeholder)}
.field input:focus{border-color:var(--accent)}
.lp-pass{position:relative;display:flex}
.lp-pass input{padding-right:48px}
.lp-eye{position:absolute;right:2px;top:2px;width:44px;height:44px;display:flex;align-items:center;justify-content:center;
  background:none;border:0;border-radius:8px;color:var(--ink-3);cursor:pointer}
.lp-error{margin:0;font-size:13px;color:var(--red)}
#turnstile-box{min-height:65px}
.lp-submit,.lp-secondary{height:48px;width:100%;display:flex;align-items:center;justify-content:center;gap:10px;
  font:inherit;font-size:15px;font-weight:600;border-radius:8px;cursor:pointer}
.lp-submit{border:0;background:var(--accent);color:var(--accent-ink)}
.lp-submit:hover{filter:brightness(.95)}
.lp-submit:disabled{opacity:.75;cursor:default;filter:none}
.lp-secondary{border:1px solid var(--line);background:var(--panel);color:var(--ink)}
button:focus-visible,.field input:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
/* Standalone/PWA windows have no browser chrome to show an in-flight spinner, so the
   button needs its own — otherwise a slow login looks like nothing happened and users
   click Sign in again. */
.spinner{display:inline-block;width:13px;height:13px;margin-right:7px;vertical-align:-2px;
  border:2px solid rgba(255,255,255,.45);border-top-color:currentColor;border-radius:50%;
  animation:panda-spin .7s linear infinite}
@keyframes panda-spin{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion: reduce){.spinner{animation:none}}

.dev{border:1px dashed var(--line);border-radius:10px;padding:16px 18px}
.dev h2{margin:0 0 2px;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-2)}
.dev p{margin:0 0 10px;font-size:11.5px;color:var(--ink-3)}
.dev .grid{display:grid;grid-template-columns:1fr 1fr;gap:6px;max-height:260px;overflow-y:auto}
.dev button{min-width:0;overflow-wrap:anywhere;background:var(--accent-soft);color:var(--ink);border:1px solid var(--line);
  border-radius:8px;font:inherit;font-size:12.5px;padding:7px 8px;text-align:left;cursor:pointer}
.dev button b{display:block;font-size:12px;color:var(--link)}
.dev button small{color:var(--ink-3);font-size:10.5px}
.dev button:hover{border-color:var(--accent)}
.dev button.on{outline:2px solid var(--accent);outline-offset:-2px}

.pwa-ios-banner{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:80;
  display:flex;align-items:center;gap:12px;max-width:90vw;
  background:var(--panel);border:1px solid var(--line);border-radius:9px;box-shadow:0 14px 40px rgba(0,0,0,.2);
  padding:10px 14px;font-size:12.5px;color:var(--ink-2)}
.pwa-ios-banner b{color:var(--ink)}
.pwa-ios-banner button{border:0;background:none;color:var(--ink-3);font-size:18px;line-height:1;cursor:pointer;padding:0 2px}

@media (min-width:960px){
  .lp-brand{position:sticky;top:0;align-self:flex-start;height:max(640px,100vh)}
}
@media (max-width:959px){
  .lp{align-content:flex-start}
  .lp-brand,.lp-main{flex-basis:100%}
  .lp-brand{flex-direction:row;align-items:center;padding:20px 24px;gap:16px}
  .lp-brand-copy{display:none}
  .lp-logo{align-self:center;height:40px}
  .lp-main{padding:32px 24px 40px;gap:32px}
}
</style>
</head>
<body>
<div class="lp">

<section class="lp-brand">
  <div class="lp-mark">
    <div class="lp-mark-box"><svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24"><path d="M6 2h8.5v5.5a1.5 1.5 0 0 0 1.5 1.5H21v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z" fill="#5CA67F"/><path d="M16 2.6 20.4 7H17a1 1 0 0 1-1-1z" fill="#5CA67F"/><rect x="7" y="10" width="5" height="1.8" rx=".9" fill="#fff"/><rect x="7" y="13.6" width="10" height="1.8" rx=".9" fill="#fff"/><rect x="7" y="17.2" width="10" height="1.8" rx=".9" fill="#fff"/></svg></div>
    <div><b>PANDA</b><small>Human Resources</small></div>
  </div>
  <div class="lp-brand-copy">
    <h2>Personnel actions, filed and approved.</h2>
    <p>File, prepare, approve and track Personnel Action Notices through a fixed approval chain.</p>
  </div>
  <img src="{{ asset('images/bgc-white.png') }}" alt="Brookside Group of Companies" class="lp-logo">
</section>

<main class="lp-main">
  <div class="lp-top">
    <span>Trouble signing in? <b>Contact IT</b></span>
    <div class="lp-theme" role="radiogroup" aria-label="Color theme">
      <button type="button" role="radio" data-mode="light" aria-checked="false" aria-label="Light" title="Light"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
      <button type="button" role="radio" data-mode="system" aria-checked="false" aria-label="System" title="System"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg></button>
      <button type="button" role="radio" data-mode="dark" aria-checked="false" aria-label="Dark" title="Dark"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></svg></button>
    </div>
  </div>

  <div class="lp-body">
  <div>
    <h1>Sign in to PANDA</h1>
    <p>Use your company account to continue.</p>
  </div>
  {{-- Org-standard external authentication: credentials go to the company Auth API
       (never validated or stored locally); a valid company login still needs a local
       users row to get in. Every attempt lands in access_logs. --}}
  <form class="card" action="{{ route('login.post') }}" method="POST">
    @csrf
    @if ($errors->has('email'))
      <p class="lp-error" role="alert">{{ $errors->first('email') }}</p>
    @endif
    <div class="field">
      <label for="email">Work email</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" placeholder="name@bfcgroup.org">
    </div>
    <div class="field">
      <label for="p">Password</label>
      <div class="lp-pass">
        <input id="p" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
        <button type="button" class="lp-eye" id="pass-toggle" aria-label="Show password" aria-pressed="false"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
      </div>
    </div>
    @if ($turnstileSiteKey)
      <div id="turnstile-box"></div>
      @if ($errors->has('turnstile_token'))
        <p class="lp-error" role="alert">{{ $errors->first('turnstile_token') }}</p>
      @endif
      <input type="hidden" name="turnstile_token" id="turnstile-token">
    @endif
    <button type="submit" class="lp-submit" id="signin-btn"><span id="signin-label">Sign in</span></button>
  </form>

  {{-- Dev-mode only (AUTH_FAKE, never in production): one click fills the credentials,
       then press Sign in. Any password is accepted in fake mode. --}}
  @if ($devAccounts)
  <div class="dev">
    <h2>Dev accounts — AUTH_FAKE</h2>
    <p>Click a role to generate its credentials, then Sign in.</p>
    <div class="grid">
      @foreach ($devAccounts as $account)
      <button type="button" class="fill" data-email="{{ $account['email'] }}">
        <b>{{ $account['role'] }}</b>{{ $account['name'] }}<br><small>{{ $account['email'] }}</small>
      </button>
      @endforeach
    </div>
  </div>
  <script>
    document.querySelectorAll('.dev .fill').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('email').value = btn.dataset.email;
        document.getElementById('p').value = 'password'; // any password passes in AUTH_FAKE mode
        document.querySelectorAll('.dev .fill').forEach(function (b) { b.classList.remove('on'); });
        btn.classList.add('on');
        document.querySelector('.card button[type=submit]').focus();
      });
    });
  </script>
  @endif
  <button type="button" class="lp-secondary" id="pwa-install-btn" hidden>
    <svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
    Install PANDA
  </button>
  </div>

  <div aria-hidden="true" style="height:20px"></div>
</main>

</div>

{{-- iOS Safari has no beforeinstallprompt — this is the fallback instruction banner. --}}
<div id="pwa-ios-banner" class="pwa-ios-banner" hidden>
  <span>Install PANDA: tap <b>Share</b>, then <b>Add to Home Screen</b>.</span>
  <button type="button" id="pwa-ios-banner-close" aria-label="Dismiss">&times;</button>
</div>
<script>
  (function () {
    var root = document.documentElement;
    var buttons = document.querySelectorAll('.lp-theme button');
    function saved() { try { return localStorage.getItem('panda-theme'); } catch (e) { return root.dataset.theme || null; } }
    function paint(mode) { buttons.forEach(function (b) { b.setAttribute('aria-checked', String(b.dataset.mode === mode)); }); }
    paint(saved() || 'system');
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        var mode = b.dataset.mode;
        // "System" clears the override so the app follows the OS again
        if (mode === 'system') delete root.dataset.theme; else root.dataset.theme = mode;
        try { mode === 'system' ? localStorage.removeItem('panda-theme') : localStorage.setItem('panda-theme', mode); } catch (e) {}
        paint(mode);
      });
    });

    var pass = document.getElementById('p');
    var eye = document.getElementById('pass-toggle');
    eye.addEventListener('click', function () {
      var show = pass.type === 'password';
      pass.type = show ? 'text' : 'password';
      eye.setAttribute('aria-pressed', String(show));
      eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  })();
</script>
<script src="{{ asset('js/pwa.js') }}" defer></script>
@if ($turnstileSiteKey)
<script>
  window.onTurnstileReady = function () {
    window.turnstile?.render('#turnstile-box', {
      sitekey: @json($turnstileSiteKey),
      size: 'flexible',
      theme: document.documentElement.dataset.theme || 'auto',
      callback: function (token) { document.getElementById('turnstile-token').value = token; },
    });
  };
</script>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onTurnstileReady&render=explicit" async></script>
@endif
</body>
</html>
