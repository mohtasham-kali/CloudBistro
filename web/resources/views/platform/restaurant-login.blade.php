<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Restaurant sign in · Cloud Bistro</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f5f7fb;color:#172033;font-family:Inter,system-ui,sans-serif;display:grid;place-items:center;padding:24px}
.card{width:min(100%,460px);background:#fff;border:1px solid #e7eaf0;border-radius:20px;padding:36px;box-shadow:0 20px 60px #17203312}
.brand{display:flex;align-items:center;gap:12px;margin-bottom:30px}.brand img{width:48px;height:48px;object-fit:contain}.brand strong{font-size:20px}.eyebrow{font-size:12px;text-transform:uppercase;letter-spacing:1.5px;color:#e34d76;font-weight:800}
h1{font-size:29px;margin:8px 0}.muted{color:#64748b;line-height:1.6;font-size:14px}
label{display:block;font-size:13px;font-weight:700;margin:19px 0 8px}input{width:100%;height:50px;border:1px solid #d8deea;border-radius:10px;padding:0 14px;font-size:15px}
button{height:48px;border:0;border-radius:10px;background:#e83e70;color:white;font-size:15px;font-weight:700;cursor:pointer}.submit{width:100%;margin-top:22px}
.tabs{display:grid;grid-template-columns:1fr 1fr;background:#f1f3f8;padding:4px;border-radius:12px;margin:24px 0 8px}.tabs button{background:transparent;color:#64748b}.tabs button.active{background:#fff;color:#172033;box-shadow:0 2px 8px #17203312}
.error{margin-top:12px;color:#b42318;font-size:13px}.foot{margin-top:26px;text-align:center;font-size:12px;color:#94a3b8}.links{display:flex;justify-content:center;gap:18px;margin-top:18px;font-size:13px}.links a{color:#475569;text-decoration:none}.hidden{display:none}
.error{margin-top:12px;color:#b42318;font-size:13px}.toast-stack{position:fixed;top:18px;right:18px;z-index:1000;display:grid;gap:10px;width:min(390px,calc(100vw - 36px));pointer-events:none}.toast{pointer-events:auto;display:flex;gap:10px;padding:14px 16px;border-radius:12px;background:#fff;color:#172033;border:1px solid #e5e9f0;border-left:4px solid #dc2626;box-shadow:0 14px 40px #17203320;font-size:13px;line-height:1.5}.toast button{margin-left:auto;background:transparent;color:#64748b;height:auto;padding:0 3px;font-size:18px}.foot{margin-top:26px;text-align:center;font-size:12px;color:#94a3b8}.links{display:flex;justify-content:center;gap:18px;margin-top:18px;font-size:13px}.links a{color:#475569;text-decoration:none}.hidden{display:none}
</style></head><body><main class="card">
<div class="brand"><img src="{{ asset('images/platform-logo.png') }}" alt="Cloud Bistro"><strong>Cloud Bistro</strong></div>
<div class="toast-stack" id="toastStack" aria-live="polite"></div>
@if(session('error'))<div data-toast-message="{{ session('error') }}"></div>@endif
@if($errors->any())<div data-toast-messages="{{ json_encode($errors->all(), JSON_HEX_APOS | JSON_HEX_QUOT) }}"></div>@endif
<div class="eyebrow">Restaurant portal</div><h1>Welcome back.</h1>
<p class="muted">Sign in with the email and password or the 6-digit PIN provided by your Cloud Bistro administrator.</p>
<div class="tabs" role="tablist" aria-label="Login method">
<button type="button" id="emailTab" class="active" role="tab" aria-selected="true" onclick="setMode('email')">Email / Password</button>
<button type="button" id="pinTab" role="tab" aria-selected="false" onclick="setMode('pin')">PIN Login</button></div>
<form method="post" action="{{ route('restaurant.login.authenticate') }}">@csrf
<input type="hidden" name="login_method" id="loginMethod" value="{{ old('login_method','email') }}">
<div id="emailFields"><label for="email">Owner email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="owner@restaurant.com" required>
<label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required></div>
<div id="pinFields" class="hidden"><label for="pin">6-digit PIN</label><input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="••••••" disabled required></div>
@error('credentials')<div class="error">{{ $message }}</div>@enderror
<button class="submit" type="submit">Sign in to restaurant</button></form>
<div class="links"><a href="/">Cloud Bistro home</a><a href="/login/admin">Super Admin</a></div>
<div class="foot">Secure restaurant access · Cloud Bistro</div></main>
<script>
const toastStack=document.getElementById('toastStack');function showToast(message){if(!toastStack||!message)return;const item=document.createElement('div');item.className='toast';const text=document.createElement('span');text.textContent=message;const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label','Dismiss');close.onclick=()=>item.remove();item.append(text,close);toastStack.append(item);window.setTimeout(()=>item.remove(),6500);}document.querySelectorAll('[data-toast-message]').forEach(node=>showToast(node.dataset.toastMessage));document.querySelectorAll('[data-toast-messages]').forEach(node=>JSON.parse(node.dataset.toastMessages).forEach(showToast));
function setMode(mode){const pin=mode==='pin';document.getElementById('loginMethod').value=mode;document.getElementById('emailFields').classList.toggle('hidden',pin);document.getElementById('pinFields').classList.toggle('hidden',!pin);document.getElementById('emailTab').classList.toggle('active',!pin);document.getElementById('pinTab').classList.toggle('active',pin);document.getElementById('emailTab').setAttribute('aria-selected',String(!pin));document.getElementById('pinTab').setAttribute('aria-selected',String(pin));document.getElementById('email').disabled=pin;document.getElementById('password').disabled=pin;document.getElementById('email').required=!pin;document.getElementById('password').required=!pin;document.getElementById('pin').disabled=!pin;}
setMode(@json(old('login_method','email')));
</script></body></html>
