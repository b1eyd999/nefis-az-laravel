<!DOCTYPE html>
<html lang="{{ \App\Support\Locale::tag() }}">
<head>
<meta charset="UTF-8">
<meta name="referrer" content="no-referrer">
<meta name="viewport" content="width=device-width, initial-scale=1">
{{-- Sent by hand in WhatsApp; not a page for search. --}}
<meta name="robots" content="noindex, nofollow">
<title>@yield('title') | Nefis</title>
<meta property="og:title" content="@yield('title') | Nefis">
<meta property="og:description" content="{{ __('Qutunu seçin, şəklinizi və yazınızı əlavə edin. Qiyməti dərhal görəcəksiniz.') }}">
<meta property="og:image" content="{{ asset('images/og-nefis.jpg') }}">
<link rel="icon" href="/favicon.ico" sizes="32x32">
<style>
  :root{ --cream:#FBF4EA; --cream-2:#F3E4D0; --paper:#FFFDF9; --cocoa:#3A2617; --soft:rgba(58,38,23,.74); --line:rgba(58,38,23,.18);
    --flame:#D9480F; --err:#A3281C; --ok:#1F7A3D; color-scheme:light; }
  *{ box-sizing:border-box; margin:0; }
  body{ background:var(--cream); color:var(--cocoa); font:17px/1.5 -apple-system, BlinkMacSystemFont, "Inter", "Segoe UI", Roboto, sans-serif; }
  [hidden]{ display:none !important; }
  .top{ display:flex; justify-content:space-between; align-items:center; max-width:34rem; margin:0 auto; padding:1rem 1.1rem .25rem; }
  .top img{ height:2.4rem; display:block; }
  .langs{ display:flex; gap:.15rem; }
  .langs a{ color:var(--soft); text-decoration:none; font-size:.85rem; font-weight:600; padding:.5rem .55rem; border-radius:.5rem; }
  .langs a.on{ color:var(--cocoa); background:var(--cream-2); }
  .page{ max-width:34rem; margin:0 auto; padding:.75rem 1.1rem 8.5rem; }
  h1{ font-size:1.6rem; line-height:1.2; letter-spacing:-.02em; text-wrap:balance; }
  .lead{ color:var(--soft); margin-top:.4rem; }
  .btn{ display:flex; width:100%; justify-content:center; align-items:center; min-height:3.25rem; padding:.7rem 1.2rem; border:0; border-radius:.9rem;
    background:var(--flame); color:#fff; font:inherit; font-weight:700; text-decoration:none; text-align:center; cursor:pointer; }
  .btn[disabled]{ opacity:.55; cursor:default; }
  .btn.wa{ background:var(--ok); }
  :focus-visible{ outline:3px solid #F59F5A; outline-offset:2px; }
  @yield('style')
</style>
</head>
<body>
<div class="top">
  <img src="/images/logo.svg" alt="Nefis">
  @hasSection('langs')
    <nav class="langs" aria-label="{{ __('Dil') }}">
      @foreach(\App\Support\Locale::published() as $code)
        <a href="{{ \App\Support\Locale::switchUrl($code) }}" @if($code === \App\Support\Locale::current()) class="on" aria-current="true" @endif>{{ strtoupper($code) }}</a>
      @endforeach
    </nav>
  @endif
</div>
<main class="page">@yield('content')</main>
@yield('script')
</body>
</html>
