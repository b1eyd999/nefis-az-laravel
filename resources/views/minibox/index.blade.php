@extends('layouts.app')

@section('title', __('Mini box — hazır şəkilli kiçik şokoladlar') . ' | Nefis')
@section('meta_description', __('Zarafatlı yazısı və şəkli olan kiçik şokolad: «Bir öpüş borclusan!», «Telefonu qoy, görüşək!» və onlarla başqası. Hər biri 1.50 ₼, bir ədəddən sifariş.'))

@section('page_style')
  /* The banner: the words on one side, a fan of boxes on the other. */
  .mb-hero-wrap{ padding:1.5rem 0 1rem; }
  .mb-hero-wrap .crumbs{ justify-content:flex-start; margin-bottom:1rem; }
  .mb-banner{ position:relative; overflow:hidden; border-radius:1.75rem; color:#FFF6EA;
    background:
      radial-gradient(60% 80% at 85% 30%, rgba(255,170,80,.35), transparent 70%),
      radial-gradient(50% 70% at 10% 100%, rgba(214,60,70,.35), transparent 70%),
      linear-gradient(135deg, #3B1F16 0%, #5A2A1E 45%, #7A2E25 100%);
    display:grid; gap:1rem; padding:2rem 1.5rem 0; box-shadow:0 30px 60px -35px rgba(60,25,10,.7); }
  .mb-banner::before{ content:''; position:absolute; inset:0; pointer-events:none; opacity:.08;
    background-image:radial-gradient(#fff 1px, transparent 1.2px); background-size:18px 18px; }
  .mb-banner-text{ position:relative; z-index:2; display:flex; flex-direction:column; gap:.8rem; align-items:flex-start; }
  .mb-kicker{ font-size:.75rem; font-weight:700; letter-spacing:.16em; text-transform:uppercase; color:#FFC772; }
  .mb-banner h1{ color:#fff; margin:0; font-size:clamp(2.4rem, 6vw, 4rem); line-height:1; }
  .mb-banner p{ margin:0; max-width:30rem; font-size:1rem; line-height:1.65; color:rgba(255,246,234,.85); }
  .mb-chips{ display:flex; flex-wrap:wrap; gap:.5rem; }
  .mb-chips span{ border:1px solid rgba(255,255,255,.22); background:rgba(255,255,255,.08); border-radius:999px;
    padding:.4rem .85rem; font-size:.85rem; backdrop-filter:blur(6px); }
  .mb-chips b{ color:#FFC772; }
  .mb-banner .btn{ margin-top:.4rem; }

  .mb-stage{ position:relative; z-index:1; height:20rem; perspective:1400px; margin:0 -1.5rem; }
  .mb-box{ position:absolute; bottom:1.6rem; width:7.2rem; transform-style:preserve-3d; }
  .mb-3d{ display:block; position:relative; aspect-ratio:923/1704; transform-style:preserve-3d;
    transform:rotateX(-8deg) rotateY(var(--ry, -24deg)); transition:transform .6s cubic-bezier(.2,.8,.2,1); }
  .mb-box:hover .mb-3d{ transform:rotateX(-6deg) rotateY(calc(var(--ry, -24deg) * .4)) translateY(-.6rem); }
  .mb-front{ position:absolute; inset:0; width:100%; height:100%; object-fit:cover; border-radius:3px;
    box-shadow:inset 0 0 0 1px rgba(255,255,255,.15); backface-visibility:hidden; }
  .mb-side, .mb-top{ position:absolute; background-image:var(--img); background-size:cover; }
  .mb-side{ top:0; left:100%; width:17%; height:100%; transform-origin:left center; transform:rotateY(90deg);
    background-position:right center; }
  .mb-top{ left:0; bottom:100%; width:100%; height:9.2%; transform-origin:center bottom; transform:rotateX(90deg);
    background-position:center top; }
  .mb-side::after, .mb-top::after{ content:''; position:absolute; inset:0; }
  .mb-side::after{ background:linear-gradient(90deg, rgba(0,0,0,.45), rgba(0,0,0,.62)); }
  .mb-top::after{ background:rgba(255,255,255,.18); }
  .mb-shadow{ position:absolute; left:-8%; right:-20%; bottom:-.9rem; height:1.4rem; border-radius:50%;
    background:radial-gradient(closest-side, rgba(0,0,0,.55), transparent); filter:blur(3px); }
  /* The fan: the middle one forward and tallest, the others smaller, set
     back up the table and turned outwards — far enough apart that every
     picture can still be read. */
  .mb-box-1{ left:1%;  bottom:3.4rem; --ry:22deg;  transform:scale(.8); }
  .mb-box-2{ left:19%; bottom:2.5rem; --ry:12deg;  transform:scale(.9); z-index:2; }
  .mb-box-3{ left:calc(50% - 3.6rem); bottom:1.6rem; --ry:-4deg; transform:scale(1.08); z-index:3; }
  .mb-box-4{ right:19%; bottom:2.5rem; --ry:-14deg; transform:scale(.9); z-index:2; }
  .mb-box-5{ right:1%;  bottom:3.4rem; --ry:-24deg; transform:scale(.8); }
  /* On a phone the banner stays about one screen-third: smaller words, the
     two facts on one line, and a lower row of boxes. */
  @media (max-width:640px){
    .mb-hero-wrap{ padding-top:1rem; }
    .mb-hero-wrap .crumbs{ margin-bottom:.6rem; }
    .mb-banner{ padding:1.25rem 1.1rem 0; gap:.25rem; border-radius:1.25rem; }
    .mb-banner-text{ gap:.5rem; }
    .mb-kicker{ font-size:.625rem; }
    .mb-banner h1{ font-size:2rem; }
    .mb-banner p{ font-size:.875rem; line-height:1.5; }
    .mb-chips{ flex-wrap:nowrap; gap:.35rem; }
    .mb-chips span{ padding:.3rem .6rem; font-size:.75rem; white-space:nowrap; }
    .mb-banner .btn{ margin-top:.15rem; padding:.55rem 1rem; font-size:.8125rem; }
    .mb-stage{ height:10.5rem; margin:0 -1.1rem; }
    .mb-box{ width:4.3rem; }
    .mb-box-1, .mb-box-5{ bottom:2.1rem; }
    .mb-box-2, .mb-box-4{ bottom:1.6rem; }
    .mb-box-3{ left:calc(50% - 2.15rem); bottom:1rem; }
  }
  /* A tablet: the boxes large, standing to the right and rising up behind
     the lower lines of the words, which stay on top and readable. */
  @media (min-width:641px) and (max-width:899px){
    .mb-banner{ padding:2.25rem 2rem 0; }
    .mb-banner-text{ z-index:5; transform:translateZ(0); max-width:58%; text-shadow:0 2px 12px rgba(40,15,8,.8); }
    .mb-stage{ isolation:isolate; z-index:0; height:25rem; margin:-12.5rem -2rem 0; }
    .mb-box{ width:11rem; }
    .mb-box-1{ left:auto; right:45%; bottom:2.6rem; --ry:18deg;  transform:scale(.84); z-index:1; }
    .mb-box-2{ left:auto; right:31%; bottom:1.6rem; --ry:10deg;  transform:scale(.94); z-index:2; }
    .mb-box-3{ left:auto; right:15%; bottom:.8rem;  --ry:-6deg;  transform:scale(1.04); z-index:3; }
    .mb-box-4{ right:4%;  bottom:3.2rem; --ry:-16deg; transform:scale(.86); z-index:2; }
    .mb-box-5{ right:0;   bottom:8.6rem; --ry:-24deg; transform:scale(.74); z-index:1; }
  }
  @media (min-width:900px){
    .mb-banner{ grid-template-columns:minmax(0, .95fr) minmax(0, 1.25fr); align-items:center; padding:3rem 0 0 3.25rem; min-height:26rem; }
    .mb-banner-text{ padding-bottom:3rem; }
    .mb-stage{ height:26rem; margin:0; }
    .mb-box{ width:8.8rem; }
    .mb-box-1, .mb-box-5{ bottom:4.4rem; }
    .mb-box-2, .mb-box-4{ bottom:3.2rem; }
    .mb-box-3{ left:calc(50% - 4.4rem); bottom:2rem; }
  }
  @media (prefers-reduced-motion: reduce){ .mb-3d{ transition:none; } }
  /* Tall, narrow pictures: more of them to a row than the usual box. */
  .mb-grid{ display:grid; gap:1rem; grid-template-columns:repeat(2, minmax(0, 1fr)); }
  @media (min-width:700px){ .mb-grid{ grid-template-columns:repeat(3, minmax(0, 1fr)); } }
  @media (min-width:1000px){ .mb-grid{ grid-template-columns:repeat(4, minmax(0, 1fr)); } }
  /* The whole picture is the product, so the card shows all of it rather
     than the catalogue's usual 4:3 window onto the middle. */
  .mb-grid .p-card-media{ aspect-ratio:923 / 1704; }
  .mb-grid .p-card-media img{ width:100%; height:100%; object-fit:cover; }
  .mb-steps{ display:grid; gap:.7rem; margin-top:1rem; }
  .mb-step{ display:flex; gap:.8rem; align-items:flex-start; }
  .mb-step b{ flex:none; width:1.7rem; height:1.7rem; border-radius:50%; display:grid; place-items:center;
    background:var(--cream-2); color:var(--gold-deep); font-size:.8125rem; }
@endsection

@section('content')
@php
  /* Five to stand in the banner: the owner's favourites where they are on
     the shelf, else simply the first five. */
  $pick = ['mini-bir-opus-borclusan', 'mini-telefonu-qoy-gorusek', 'mini-bir-jest-ele', 'mini-cox-naz-eleme-sokolad-eriyir', 'mini-bir-sans-ver-de'];
  $show = $designs->whereIn('slug', $pick)->sortBy(fn ($d) => array_search($d->slug, $pick))->values();
  if ($show->count() < 5) {
    $show = $show->concat($designs->whereNotIn('slug', $pick))->take(5)->values();
  }
  $from = (float) $designs->map->priceFrom()->filter()->min();
@endphp
<section class="mb-hero-wrap">
  <div class="wrap">
    <nav class="crumbs" aria-label="{{ __('Səhifənin yeri') }}">
      <a href="{{ lroute('home') }}">{{ __('Ana səhifə') }}</a><span aria-hidden="true">›</span>
      <span aria-current="page">Mini box</span>
    </nav>

    <div class="mb-banner">
      <div class="mb-banner-text">
        <span class="mb-kicker">{{ __('Kiçik şokolad, böyük söz') }}</span>
        <h1>Mini box</h1>
        <p>{{ __('Şəkli və yazısı hazır kiçik şokoladlar. Demək istədiyinizi deyən dizaynı seçin, qalanını biz edək.') }}</p>
        <div class="mb-chips">
          <span><b>{{ \App\Support\Price::format($from) }}</b> {{ __('bir ədəddən sifariş') }}</span>
          <span><b>{{ $designs->count() }}</b> {{ __('hazır dizayn') }}</span>
        </div>
        <a href="#mini-designs" class="btn btn-primary">{{ __('Dizaynlara bax') }}
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
        </a>
      </div>

      {{-- The boxes themselves, as they will stand on a table: the design on
           the front, the same picture darkened round the side and the top. --}}
      <div class="mb-stage" aria-hidden="true">
        @foreach($show as $i => $d)
          @php $img = \App\Support\Media::url($d->catalogImage()); @endphp
          <span class="mb-box mb-box-{{ $i + 1 }}" style="--img:url('{{ $img }}')">
            <span class="mb-3d">
              <img src="{{ $img }}" alt="" class="mb-front" @if($i < 3) fetchpriority="high" @else loading="lazy" @endif decoding="async">
              <span class="mb-side"></span>
              <span class="mb-top"></span>
            </span>
            <span class="mb-shadow"></span>
          </span>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section id="mini-designs" style="scroll-margin-top:6rem;">
  <div class="wrap">
    <div class="mb-grid">
      @foreach($designs as $i => $design)
        @include('partials.p-card', ['product' => $design, 'first' => $i < 4])
      @endforeach
    </div>
  </div>
</section>

<section class="tinted">
  <div class="wrap wrap-narrow">
    <h2>{{ __('Necə sifariş olunur') }}</h2>
    <div class="mb-steps">
      <div class="mb-step"><b>1</b><span>{{ __('Bəyəndiyiniz dizaynı seçin.') }}</span></div>
      <div class="mb-step"><b>2</b><span>{{ __('Neçə ədəd lazım olduğunu yazın və səbətə əlavə edin.') }}</span></div>
      <div class="mb-step"><b>3</b><span>{{ __('Sifarişi verin; Bakıda ünvana çatdırırıq, bölgələrə poçtla göndəririk.') }}</span></div>
    </div>
  </div>
</section>
@endsection
