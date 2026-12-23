<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Cloud Bistro Control Center')</title>
<style>
:root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#172033;background:#f5f7fb}*{box-sizing:border-box}body{margin:0}.sidebar{position:fixed;inset:0 auto 0 0;width:258px;background:#111827;color:#d6dce7;padding:22px 15px;display:flex;flex-direction:column;z-index:20}.brand{display:flex;align-items:center;gap:11px;padding:2px 10px 24px;border-bottom:1px solid #293244;color:#fff;text-decoration:none}.brand img{width:40px;height:40px;object-fit:contain;background:#fff;border-radius:10px}.brand strong{font-size:16px;letter-spacing:-.3px}.brand small{display:block;color:#8e9bb0;font-size:10px;letter-spacing:1.3px;text-transform:uppercase;margin-top:3px}.nav-label{font-size:10px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:#758198;padding:22px 12px 8px}.nav{display:grid;gap:5px}.nav a{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:9px;color:#aeb8c8;text-decoration:none;font-size:13px;font-weight:600;transition:.15s}.nav a:hover{background:#202b3d;color:#fff}.nav a.active{background:#e83e70;color:#fff;box-shadow:0 6px 16px #e83e7030}.nav .ico{width:18px;text-align:center;font-size:15px}.side-bottom{margin-top:auto;border-top:1px solid #293244;padding:16px 8px 0}.admin-meta{font-size:12px;color:#fff;font-weight:700}.admin-meta small{display:block;color:#8e9bb0;font-weight:400;margin-top:4px}.side-bottom form{margin-top:13px}.side-bottom button{width:100%;background:#263246;color:#e2e8f0;border:0;border-radius:8px;padding:10px;text-align:left;font-weight:700;cursor:pointer}.main{min-height:100vh}.main.with-sidebar{margin-left:258px}.topbar{height:70px;background:#fff;border-bottom:1px solid #e7eaf0;display:flex;align-items:center;justify-content:space-between;padding:0 34px}.topbar strong{font-size:14px}.topbar span{font-size:12px;color:#718096}.wrap{max-width:1380px;margin:28px auto;padding:0 34px 50px}.panel{background:#fff;border:1px solid #e5e9f0;border-radius:13px;padding:22px;margin:18px 0;box-shadow:0 2px 8px #1720330a}h1{font-size:25px;margin:0 0 18px}h2{font-size:18px;margin:0 0 16px}label{display:block;font-size:13px;font-weight:600;margin:10px 0 6px}input,select,textarea{width:100%;padding:10px 12px;border:1px solid #d5dbe5;border-radius:7px;background:white;font:inherit}button,.btn{display:inline-block;border:0;border-radius:7px;background:#e83e70;color:white;padding:9px 13px;font-weight:700;cursor:pointer;text-decoration:none;font-size:13px}.btn.secondary,button.secondary{background:#475569}.danger{background:#b91c1c!important}.success{background:#15803d!important}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}.actions{display:flex;gap:7px;flex-wrap:wrap;align-items:center}table{width:100%;border-collapse:collapse;font-size:13px}th,td{text-align:left;padding:12px 9px;border-bottom:1px solid #edf0f4;vertical-align:top}th{color:#64748b;font-weight:600}.muted{color:#64748b;font-size:13px}.alert{padding:12px;border-radius:8px;background:#ecfdf5;color:#166534;margin:12px 0}.errors{padding:12px;border-radius:8px;background:#fef2f2;color:#991b1b;margin:12px 0}.status{font-weight:600;text-transform:capitalize}.inline{display:inline}.auth{max-width:430px;margin:7vh auto}.auth .panel{padding:30px}.mobile-toggle{display:none;border:0;background:#111827;color:#fff;border-radius:7px;padding:8px 11px}
dialog.modal{border:0;border-radius:14px;padding:0;width:min(780px,calc(100vw - 32px));max-height:calc(100vh - 48px);overflow:hidden;box-shadow:0 24px 70px #11182738;color:#172033;background:#fff}dialog.modal::backdrop{background:#11182780;backdrop-filter:blur(2px)}.modal-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e9f0}.modal-head h2{margin:0;font-size:18px}.modal-body{padding:20px 22px;max-height:calc(100vh - 150px);overflow:auto}.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:14px;border-top:1px solid #edf0f4}
.toast-stack{position:fixed;top:18px;right:18px;z-index:1000;display:grid;gap:10px;width:min(390px,calc(100vw - 36px));pointer-events:none}.toast{pointer-events:auto;display:flex;align-items:flex-start;gap:10px;padding:13px 15px;border-radius:10px;background:#fff;color:#172033;border:1px solid #e5e9f0;border-left:4px solid #15803d;box-shadow:0 14px 40px #17203320;font-size:13px;line-height:1.45}.toast.error{border-left-color:#dc2626}.toast button{margin-left:auto;background:transparent;color:#64748b;padding:0 3px;font-size:18px;line-height:1}
@media(max-width:900px){.sidebar{transform:translateX(-100%);transition:transform .2s}.sidebar.open{transform:translateX(0)}.main.with-sidebar{margin-left:0}.mobile-toggle{display:inline-block}.topbar{padding:0 18px}.wrap{padding:0 18px 35px;margin:20px auto}}
</style>
</head>
<body>
@if(auth('platform_admin')->check())
<aside class="sidebar" id="platformSidebar">
<a class="brand" href="{{ route('platform.overview') }}"><img src="{{ asset('images/platform-logo.png') }}" alt="Cloud Bistro"><span><strong>Cloud Bistro</strong><small>Platform control</small></span></a>
<div class="nav-label">Workspace</div>
<nav class="nav">
<a class="{{ request()->routeIs('platform.overview') ? 'active' : '' }}" href="{{ route('platform.overview') }}"><span class="ico">▦</span>Overview</a>
<a class="{{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}" href="{{ route('platform.tenants.index') }}"><span class="ico">▣</span>Restaurants</a>
<a class="{{ request()->routeIs('platform.builds.*') ? 'active' : '' }}" href="{{ route('platform.builds.index') }}"><span class="ico">◈</span>Mobile build manager</a>
<div class="nav-label">Commercial</div>
<a class="{{ request()->routeIs('platform.billing.packages*') ? 'active' : '' }}" href="{{ route('platform.billing.packages') }}"><span class="ico">◇</span>Packages</a>
<a class="{{ request()->routeIs('platform.billing.payments*') ? 'active' : '' }}" href="{{ route('platform.billing.payments') }}"><span class="ico">＄</span>Payments</a>
<div class="nav-label">System</div>
<a class="{{ request()->routeIs('platform.settings.*') ? 'active' : '' }}" href="{{ route('platform.settings.index') }}"><span class="ico">⚙</span>Platform settings</a>
<a class="{{ request()->routeIs('platform.license.*') ? 'active' : '' }}" href="{{ route('platform.license.index') }}"><span class="ico">◇</span>License</a>
<a class="{{ request()->routeIs('platform.audit.*') ? 'active' : '' }}" href="{{ route('platform.audit.index') }}"><span class="ico">≡</span>Audit log</a>
</nav>
<div class="side-bottom"><div class="admin-meta">{{ auth('platform_admin')->user()->name }}<small>Super Administrator</small></div><form method="post" action="{{ route('platform.logout') }}">@csrf<button type="submit">↪ &nbsp; Sign out</button></form></div>
</aside>
@endif
<div class="main {{ auth('platform_admin')->check() ? 'with-sidebar' : '' }}">
@if(auth('platform_admin')->check())
<header class="topbar"><div style="display:flex;align-items:center;gap:12px"><button class="mobile-toggle" id="sidebarToggle" type="button">☰</button><strong>@yield('title', 'Platform overview')</strong></div><span>Cloud Bistro · Control Center</span></header>
@else
<header class="topbar"><strong>Cloud Bistro · Platform access</strong><span>Secure administrator sign-in</span></header>
@endif
<main class="wrap">
@if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
@if($errors->any())<div class="errors"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false"></div>
@if(session('status'))<div data-toast="success" data-message="{{ session('status') }}"></div>@endif
@if(session('error'))<div data-toast="error" data-message="{{ session('error') }}"></div>@endif
@if($errors->any())<div data-toast="error" data-messages="{{ json_encode($errors->all(), JSON_HEX_APOS | JSON_HEX_QUOT) }}"></div>@endif
@yield('content')
</main>
</div>
<script>
const toggle=document.getElementById('sidebarToggle');const sidebar=document.getElementById('platformSidebar');if(toggle&&sidebar){toggle.addEventListener('click',()=>sidebar.classList.toggle('open'));document.addEventListener('click',e=>{if(window.innerWidth<=900&&!sidebar.contains(e.target)&&!toggle.contains(e.target))sidebar.classList.remove('open')});}
document.addEventListener('click',e=>{const opener=e.target.closest('[data-modal-open]');if(opener){const modal=document.getElementById(opener.dataset.modalOpen);if(modal&&typeof modal.showModal==='function'){modal.showModal();}return;}const closer=e.target.closest('[data-modal-close]');if(closer){const modal=closer.closest('dialog.modal');if(modal&&typeof modal.close==='function'){modal.close();}return;}if(e.target.matches('dialog.modal')){const rect=e.target.getBoundingClientRect();const inside=e.clientX>=rect.left&&e.clientX<=rect.right&&e.clientY>=rect.top&&e.clientY<=rect.bottom;if(!inside&&typeof e.target.close==='function'){e.target.close();}}});
const toastStack=document.getElementById('toastStack');
function showPlatformToast(message,type){if(!toastStack||!message)return;const item=document.createElement('div');item.className='toast'+(type==='error'?' error':'');const text=document.createElement('span');text.textContent=message;const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label','Dismiss');close.onclick=()=>item.remove();item.append(text,close);toastStack.append(item);window.setTimeout(()=>item.remove(),6000);}
document.querySelectorAll('[data-toast]').forEach(node=>{const type=node.dataset.toast;if(node.dataset.message){showPlatformToast(node.dataset.message,type);}if(node.dataset.messages){try{JSON.parse(node.dataset.messages).forEach(msg=>showPlatformToast(msg,type));}catch(_){}}});
</script>
</body>
</html>