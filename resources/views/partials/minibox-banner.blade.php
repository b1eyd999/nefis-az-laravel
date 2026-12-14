{{-- The Mini box banner: the words beside a fan of five boxes in 3D.
     On its own page the button scrolls to the designs; anywhere else
     ($home) the whole banner is one link to that page. --}}
@php
  $home = $home ?? false;
  $tag = $home ? 'a' : 'div';
  $btn = $home ? 'span' : 'a';
  $show = \App\Support\MiniBox::banner($designs);
  $from = (float) $designs->map->priceFrom()->filter()->min();
  $t = fn ($k) => \App\Support\MiniBox::text($k);
@endphp
@once
<style>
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
  .mb-top-row{ display:flex; flex-wrap:wrap; align-items:center; gap:.6rem .8rem; }
  .mb-new{ display:inline-flex; align-items:center; gap:.4rem; padding:.32rem .75rem .32rem .6rem; border-radius:999px;
    background:linear-gradient(135deg,#FF8A00,#F0442E); color:#fff; font-size:.72rem; font-weight:800; letter-spacing:.12em;
    text-transform:uppercase; box-shadow:0 6px 18px -6px rgba(255,110,30,.8); animation:mb-new-pulse 2.4s ease-in-out infinite; }
  .mb-new::before{ content:''; width:.45rem; height:.45rem; border-radius:50%; background:#fff; box-shadow:0 0 0 3px rgba(255,255,255,.3); }
  @keyframes mb-new-pulse{ 0%,100%{ box-shadow:0 6px 18px -6px rgba(255,110,30,.8), 0 0 0 0 rgba(255,138,0,.55); }
    50%{ box-shadow:0 6px 18px -6px rgba(255,110,30,.8), 0 0 0 8px rgba(255,138,0,0); } }
  @media (prefers-reduced-motion: reduce){ .mb-new{ animation:none; } }
  .mb-kicker{ font-size:.75rem; font-weight:700; letter-spacing:.16em; text-transform:uppercase; color:#FFC772; }
  .mb-banner .mb-title{ color:#fff; margin:0; font-size:clamp(2.4rem, 6vw, 4rem); line-height:1; }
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
    .mb-banner .mb-title{ font-size:2rem; }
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
    .mb-banner{ grid-template-columns:minmax(0, .95fr) minmax(0, 1.25fr); align-items:end; padding:2.5rem 0 0 3.25rem; }
    .mb-banner-text{ padding-bottom:2.75rem; align-self:center; }
    /* Just tall enough for the middle box, so no empty band sits over the fan. */
    .mb-stage{ height:21rem; margin:0; }
    .mb-box{ width:8.8rem; }
    .mb-box-1, .mb-box-5{ bottom:4.4rem; }
    .mb-box-2, .mb-box-4{ bottom:3.2rem; }
    .mb-box-3{ left:calc(50% - 4.4rem); bottom:2rem; }
  }
  @media (prefers-reduced-motion: reduce){ .mb-3d{ transition:none; } }
  a.mb-banner{ text-decoration:none; }
  a.mb-banner:hover .mb-3d{ transform:rotateX(-6deg) rotateY(calc(var(--ry, -24deg) * .4)) translateY(-.6rem); }
  a.mb-banner:focus-visible{ outline:3px solid #FFC772; outline-offset:3px; }
</style>
@endonce
<{{ $tag }} class="mb-banner"@if($home) href="{{ lroute('minibox.index') }}" aria-label="Mini box"@endif>
      <div class="mb-banner-text">
        <span class="mb-top-row"><span class="mb-new">{{ __('Yeni') }}</span><span class="mb-kicker">{{ $t('eyebrow') }}</span></span>
        <{{ $home ? 'h2' : 'h1' }} class="mb-title">{{ $t('title') }}</{{ $home ? 'h2' : 'h1' }}>
        <p>{{ $t('lede') }}</p>
        <div class="mb-chips">
          <span><b>{{ \App\Support\Price::format($from) }}</b> {{ $t('price_note') }}</span>
          <span><b>{{ $designs->count() }}</b> {{ $t('count_note') }}</span>
        </div>
        <{{ $btn }} @unless($home) href="#mini-designs" @endunless class="btn btn-primary">{{ $t('button') }}
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
        </{{ $btn }}>
      </div>

      {{-- The boxes themselves, as they will stand on a table: the design on
           the front, the same picture darkened round the side and the top. --}}
      <div class="mb-stage" aria-hidden="true">
        @foreach($show as $i => $d)
          @php $img = \App\Support\Media::url($d->catalogImage()); @endphp
          <span class="mb-box mb-box-{{ $i + 1 }}" style="--img:url('{{ $img }}')">
            <span class="mb-3d">
              <img src="{{ $img }}" alt="" class="mb-front" @if($i < 3 && ! $home) fetchpriority="high" @else loading="lazy" @endif decoding="async">
              <span class="mb-side"></span>
              <span class="mb-top"></span>
            </span>
            <span class="mb-shadow"></span>
          </span>
        @endforeach
      </div>
    </{{ $tag }}>
