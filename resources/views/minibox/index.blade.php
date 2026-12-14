@extends('layouts.app')

@section('title', __('Mini box — hazır şəkilli kiçik şokoladlar') . ' | Nefis')
@section('meta_description', __('Zarafatlı yazısı və şəkli olan kiçik şokolad: «Bir öpüş borclusan!», «Telefonu qoy, görüşək!» və onlarla başqası. Hər biri 1.50 ₼, bir ədəddən sifariş.'))

@section('page_style')
  .mb-facts{ display:grid; gap:.6rem; grid-template-columns:repeat(auto-fit, minmax(12rem, 1fr)); margin-top:1.5rem; }
  .mb-fact{ border:1px solid var(--line); border-radius:.9rem; padding:.85rem 1rem; background:var(--paper); }
  .mb-fact span{ display:block; font-size:.75rem; font-weight:700; letter-spacing:.08em;
    text-transform:uppercase; color:var(--gold-deep); margin-bottom:.25rem; }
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
<section class="page-hero" style="padding-bottom:0;">
  <div class="wrap">
    <nav class="crumbs" aria-label="{{ __('Səhifənin yeri') }}">
      <a href="{{ lroute('home') }}">{{ __('Ana səhifə') }}</a><span aria-hidden="true">›</span>
      <span aria-current="page">Mini box</span>
    </nav>
    <span class="eyebrow" style="justify-content:center;">{{ __('Kiçik şokolad, böyük söz') }}</span>
    <h1>Mini box</h1>
    <p class="lede" style="margin-inline:auto;">{{ __('Şəkli və yazısı hazır kiçik şokoladlar. Demək istədiyinizi deyən dizaynı seçin, qalanını biz edək.') }}</p>

    <div class="mb-facts">
      <div class="mb-fact"><span>{{ __('Qiymət') }}</span>{{ \App\Support\Price::format((float) $designs->map->priceFrom()->filter()->min()) }} — {{ __('bir ədəddən sifariş') }}</div>
      <div class="mb-fact"><span>{{ __('Dizayn') }}</span>{{ __(':n hazır dizayn, heç nə yazmağa ehtiyac yoxdur', ['n' => $designs->count()]) }}</div>
    </div>
  </div>
</section>

<section>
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
