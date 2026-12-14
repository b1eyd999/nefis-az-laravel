@extends('layouts.app')

@section('title', __('Mini box — hazır şəkilli kiçik şokoladlar') . ' | Nefis')
@section('meta_description', __('Zarafatlı yazısı və şəkli olan kiçik şokolad: «Bir öpüş borclusan!», «Telefonu qoy, görüşək!» və onlarla başqası. Hər biri 1.50 ₼, bir ədəddən sifariş.'))

@section('page_style')
  /* Tall, narrow pictures: more of them to a row than the usual box. */
  .mb-grid{ display:grid; gap:1rem; grid-template-columns:repeat(2, minmax(0, 1fr)); }
  @media (min-width:700px){ .mb-grid{ grid-template-columns:repeat(3, minmax(0, 1fr)); } }
  @media (min-width:1000px){ .mb-grid{ grid-template-columns:repeat(4, minmax(0, 1fr)); } }
  /* The whole picture is the product, so the card shows all of it rather
     than the catalogue's usual 4:3 window onto the middle. */
  .mb-grid .p-card-media{ aspect-ratio:923 / 1704; }
  .mb-grid .p-card-media img{ width:100%; height:100%; object-fit:cover; }
  /* On a phone every card would repeat the same «Hazır şəkilli mini şokolad»
     under its picture: the page says it once, at the top. */
  @media (max-width:640px){ .mb-grid .p-card-body p.pc-desc, .mb-grid .pc-more{ display:none; } }
  .mb-steps{ display:grid; gap:.7rem; margin-top:1rem; }
  .mb-step{ display:flex; gap:.8rem; align-items:flex-start; }
  .mb-step b{ flex:none; width:1.7rem; height:1.7rem; border-radius:50%; display:grid; place-items:center;
    background:var(--cream-2); color:var(--gold-deep); font-size:.8125rem; }
@endsection

@section('content')
@php $t = fn ($k) => \App\Support\MiniBox::text($k); @endphp
<section class="mb-hero-wrap">
  <div class="wrap">
    <nav class="crumbs" aria-label="{{ __('Səhifənin yeri') }}">
      <a href="{{ lroute('home') }}">{{ __('Ana səhifə') }}</a><span aria-hidden="true">›</span>
      <span aria-current="page">Mini box</span>
    </nav>

    @include('partials.minibox-banner', ['designs' => $designs])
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
    <h2>{{ $t('how_title') }}</h2>
    <div class="mb-steps">
      <div class="mb-step"><b>1</b><span>{{ $t('how_1') }}</span></div>
      <div class="mb-step"><b>2</b><span>{{ $t('how_2') }}</span></div>
      <div class="mb-step"><b>3</b><span>{{ $t('how_3') }}</span></div>
    </div>
  </div>
</section>
@endsection
