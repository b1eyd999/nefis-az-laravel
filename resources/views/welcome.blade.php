@extends('layouts.app')

@section('title', __('Nefis, Şəkilli Şokolad Qutuları və Fərdi Hədiyyələr Bakıda'))
@section('meta_description', __('Ad günü, sevgiliyə, 8 Mart və hər münasibətə fərdi hədiyyə: öz şəkliniz və sözlərinizlə şokolad qutusu. Onlayn sifariş, Bakıda və bütün Azərbaycanda çatdırılma.'))

@php
  /* The questions, and the three steps below, come from the one list the
     owner edits in the admin — the same list the /suallar and /nece-isleyir
     pages show. They used to be written here, and one answer went on telling
     visitors an order needed signing up long after the checkout had stopped
     asking. */
  $faq = \App\Support\Info::faq();
  /* Only these five are printed below; the rest live on /suallar. The slice
     is taken here and used in both places on purpose — Google asks that
     marked-up questions be the ones a visitor can actually read on the
     page, and the home page was offering eight while showing five. */
  $faqShown = array_slice($faq, 0, 5);
  $steps = \App\Support\Info::steps();
  $info = \App\Support\Info::all();
@endphp

@push('jsonld')
  {{ \App\Support\Seo::jsonLd(['@graph' => array_merge(\App\Support\Seo::organization()['@graph'], [\App\Support\Seo::faq($faqShown)])]) }}
@endpush

@section('page_style')
  .p-card-media{ aspect-ratio:4/5; }
  /* several slides: stacked in one grid cell, so the banner keeps the tallest one's height */
  /* The banner's own controls: dots that stretch into a lit bar. A slide is
     changed by them, by a swipe, or by waiting. */
    transition:width .35s var(--ease), background .35s, box-shadow .35s; }
  /* Under the cursor a dot lights up whole, in honey yellow. */
    box-shadow:0 0 12px rgba(245,179,1,.65); }
@endsection

@section('content')

  @include('partials.hero')

  <!-- COLLECTIONS -->
  {{-- The Mini box, shown as it stands on its own page; the whole banner
       is a link there. Only while there are designs on that shelf. --}}
  @if(\App\Support\MiniBox::ready())
    <section class="mb-home" style="padding:1rem 0 0;">
      <div class="wrap">
        @include('partials.minibox-banner', ['designs' => \App\Support\MiniBox::designs(), 'home' => true])
      </div>
    </section>
  @endif

  <section id="collections">
    <div class="wrap">
      {{-- The page's one heading, whatever the banner above is doing. It is
           a label over the designs, not a billboard: at the old size it ran
           to three lines and pushed the first row of boxes off the screen. --}}
      <div class="section-head center reveal" style="margin-bottom:1.75rem;">
        <span class="eyebrow" style="justify-content:center;">{{ __('Kolleksiya') }}</span>
        <h1 style="font-size:clamp(1.5rem, 2.6vw, 2rem); line-height:1.25; max-width:34rem; margin-inline:auto;">{{ __('Bakıda şəkilli şokolad qutuları və fərdi hədiyyələr') }}</h1>
      </div>
      <div class="cards-grid">
        @forelse($products as $product)
          @include('partials.p-card', ['product' => $product, 'first' => $loop->index < 2])
        @empty
          <div class="p-card reveal">
            <div class="p-card-media"><span class="tag">{{ __('Milli Ornament') }}</span><span class="ph-ico">🍫</span></div>
            <div class="p-card-body">
              <h3>Azerbaijan Style</h3>
              <p>{{ __('Milli ornament motivləri ilə bəzədilmiş, qürur oyadan dizayn.') }}</p>
              <div class="p-card-foot">
                <span class="p-card-price">{{ __('Tezliklə') }}</span>
              </div>
            </div>
          </div>
          <div class="p-card reveal">
            <div class="p-card-media"><span class="tag">{{ __('Cütlük Üçün') }}</span><span class="ph-ico">💕</span></div>
            <div class="p-card-body">
              <h3>Couple Box</h3>
              <p>{{ __('Sevginizi göstərmək üçün ikinizin şəkli ilə xüsusi dizayn.') }}</p>
              <div class="p-card-foot">
                <span class="p-card-price">{{ __('Tezliklə') }}</span>
              </div>
            </div>
          </div>
          <div class="p-card reveal">
            <div class="p-card-media"><span class="tag">{{ __('Klassik') }}</span><span class="ph-ico">🎁</span></div>
            <div class="p-card-body">
              <h3>Kinder Style</h3>
              <p>{{ __('Tanış və sevimli qablaşdırma üzərində sizin şəkliniz.') }}</p>
              <div class="p-card-foot">
                <span class="p-card-price">{{ __('Tezliklə') }}</span>
              </div>
            </div>
          </div>
          <div class="p-card reveal">
            <div class="p-card-media"><span class="tag">{{ __('Populyar') }}</span><span class="ph-ico">✨</span></div>
            <div class="p-card-body">
              <h3>Milka Style</h3>
              <p>{{ __('Yumşaq bənövşəyi qablaşdırma üzərində fərdi toxunuş.') }}</p>
              <div class="p-card-foot">
                <span class="p-card-price">{{ __('Tezliklə') }}</span>
              </div>
            </div>
          </div>
        @endforelse
      </div>
      @if(($designCount ?? 0) > $products->count())
        <div class="collections-foot reveal">
          <a href="{{ lroute('designs.index') }}" class="btn btn-ghost">
            {{ __('Bütün :count dizayna bax', ['count' => $designCount]) }}
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </a>
        </div>
      @endif

      {{-- The sentence search engines read, kept word for word but moved below
           the boxes. It used to stand between the heading and the first design
           and, with a second heading saying the same thing again, pushed the
           whole shop more than two screens down on a phone. A customer comes
           here to see the boxes; this is for whoever arrives from a search. --}}
      <p class="lede collections-note">{{ \App\Models\HeroSlide::numbers(__('Öz şəklinizi və sözlərinizi seçdiyiniz dizaynın üzərinə əlavə edin, önizləməni elə burada görün — qutunu biz yığıb Bakıya çatdırırıq. Ad günü, sevgiliyə, toya, yeni doğulana və korporativ hədiyyələr üçün {dizayn} hazır dizayn.')) }}</p>
    </div>
  </section>

  <!-- FEATURES -->
  <section class="features">
    <div class="wrap">
      <div class="features-grid">
        <div class="feature-card reveal">
          <div class="ico">📸</div>
          <h3>{{ __('Fərdi Şəkil Çapı') }}</h3>
          <p>{{ __('Üz və ya tam boy şəklinizi yüksək keyfiyyətdə qutuya çap edirik.') }}</p>
        </div>
        <div class="feature-card reveal">
          <div class="ico">🍫</div>
          <h3>{{ __('Premium Şokolad') }}</h3>
          <p>{{ __('Yalnız keyfiyyətli, təzə şokolad məhsullarından istifadə edirik.') }}</p>
        </div>
        <div class="feature-card reveal">
          <div class="ico">💌</div>
          <h3>{{ __('Fərdi Yazı') }}</h3>
          <p>{{ __('İstədiyiniz mətni, adı və ya tarixi qutuya əlavə edin.') }}</p>
        </div>
        <div class="feature-card reveal">
          <div class="ico">⚡</div>
          <h3>{{ __('Sürətli Hazırlanma') }}</h3>
          <p>{{ __('Sifarişiniz qısa müddətdə hazırlanıb sizə çatdırılır.') }}</p>
        </div>
      </div>
    </div>
  </section>

  <!-- HOW IT WORKS -->
  <section id="how" class="tinted">
    <div class="wrap">
      <div class="section-head center">
        <span class="eyebrow" style="justify-content:center;">{{ __($info['how_eyebrow']) }}</span>
        <h2>{{ __($info['how_title']) }}</h2>
        <p class="lede" style="margin-inline:auto;">{{ __($info['how_lede']) }}</p>
      </div>
      <div class="steps">
        @foreach($steps as $i => $step)
          <div class="step reveal">
            @unless($loop->last)<div class="step-line"></div>@endunless
            <div class="num">{{ $i + 1 }}</div>
            <h3>{{ $step['title'] }}</h3>
            <p>{{ $step['text'] }}</p>
          </div>
        @endforeach
      </div>
      <div class="section-foot center">
        <a href="{{ lroute('info.how') }}" class="btn btn-ghost">{{ __('Ətraflı: necə işləyir') }}</a>
      </div>
    </div>
  </section>


  <!-- GIFT IDEAS: one page per occasion people search for -->
  @if($gifts->isNotEmpty())
    <section id="gifts" class="tinted">
      <div class="wrap">
        <div class="section-head center reveal">
          <span class="eyebrow" style="justify-content:center;">{{ __('Hədiyyə fikirləri') }}</span>
          <h2>{{ __('Hər Münasibətə Fərdi Hədiyyə') }}</h2>
          <p class="lede" style="margin-inline:auto;">{{ __('Ad günü, sevgiliyə, 8 Mart, körpəyə, kimə və nə üçün hədiyyə axtarırsınız?') }}</p>
        </div>
        <div class="occ-grid">
          @foreach($gifts->take(8) as $gift)
            <a class="occ-card reveal" href="{{ $gift->url() }}">
              <span class="occ-ico">{{ $gift->emoji ?: '🎁' }}</span>
              <div>
                <h3>{{ $gift->linkText() }}</h3>
                <p>{{ \Illuminate\Support\Str::limit((string) $gift->intro, 90) }}</p>
              </div>
            </a>
          @endforeach
        </div>
        @if($gifts->count() > 8)
          <div class="collections-foot reveal">
            <a href="{{ lroute('gifts.index') }}" class="btn btn-ghost">{{ __('Bütün hədiyyə fikirləri') }}
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
          </div>
        @endif
      </div>
    </section>
  @endif

  <!-- INSTAGRAM CTA -->
  <section>
    <div class="wrap">
      <div class="insta-band reveal">
        <span class="eyebrow" style="justify-content:center; color:var(--gold);">@nefis.az</span>
        <h2>{{ __('Bizi Instagramda İzləyin') }}</h2>
        <p>{{ __('Yeni dizaynlar, müştəri işləri və elanları Instagram səhifəmizdə paylaşırıq.') }}</p>
        <a href="https://www.instagram.com/nefis.az/" target="_blank" rel="noopener" class="btn btn-primary">
          {{ __('Instagrama Keç') }}
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17L17 7M17 7H9M17 7V15"/></svg>
        </a>
      </div>
    </div>
  </section>

  <!-- FAQ -->
  <section id="faq" class="tinted">
    <div class="wrap">
      <div class="section-head center reveal">
        <span class="eyebrow" style="justify-content:center;">{{ __($info['faq_eyebrow']) }}</span>
        <h2>{{ __($info['faq_title']) }}</h2>
      </div>
      <div class="faq-list reveal">
        {{-- Five here, the rest on the page of their own: the front page is
             not the place to read eight answers. --}}
        @foreach($faqShown as $i => $f)
          <details class="faq-item" @if($i === 0) open @endif>
            <summary>{{ $f['q'] }}<span class="plus"></span></summary>
            <div class="faq-a">{{ $f['a'] }}</div>
          </details>
        @endforeach
      </div>
      <div class="section-foot center">
        <a href="{{ lroute('info.faq') }}" class="btn btn-ghost">{{ __('Bütün suallar') }}</a>
        <a href="{{ lroute('info.contact') }}" class="btn btn-ghost">{{ __('Bizə yazın') }}</a>
      </div>
    </div>
  </section>

@endsection

@section('page_script')
<script>
/* The banner's own script now lives in public/js/hero.js, because the
   banner is no longer only this page's. */
</script>
<script>
/* Winter: snow falls over the home page for as long as it is open. Nothing to
   click through (pointer-events: none), and none at all for anyone who asked
   the system for less motion.

   Kept light for telephones, where the first version made the page hang for
   seconds on opening: it starts only after the page has loaded and the
   browser is idle; each flake is a small picture drawn once and stamped,
   not a blurred circle drawn afresh every frame; a phone gets fewer flakes on
   a canvas at screen resolution rather than retina; and the canvas is not
   rebuilt each time the address bar slides in or out while scrolling. */
(function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  function begin() {
    var phone = window.innerWidth < 700 || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
    var dpr = phone ? 1 : Math.min(window.devicePixelRatio || 1, 2);
    var c = document.createElement('canvas');
    c.setAttribute('aria-hidden', 'true');
    c.style.cssText = 'position:fixed;left:0;top:0;width:100%;pointer-events:none;z-index:45';
    document.body.appendChild(c);
    var ctx = c.getContext('2d');
    var W = 0, H = 0;
    function size() {
      // Tall enough for the address bar to come and go without a resize.
      var w = window.innerWidth, h = Math.max(window.innerHeight, (window.screen && window.screen.height) || 0);
      if (w === W && h <= H) return;
      W = w; H = h;
      c.width = W * dpr; c.height = H * dpr;
      c.style.height = H + 'px';
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    size();
    var later;
    window.addEventListener('resize', function () { clearTimeout(later); later = setTimeout(size, 250); });

    // One flake, drawn once: white with a soft blue-grey rim so it shows on cream.
    var S = 24, sprite = document.createElement('canvas');
    sprite.width = sprite.height = S;
    var g = sprite.getContext('2d');
    var grad = g.createRadialGradient(S / 2, S / 2, 0, S / 2, S / 2, S / 2);
    grad.addColorStop(0, 'rgba(255,255,255,1)');
    grad.addColorStop(0.45, 'rgba(255,255,255,.95)');
    grad.addColorStop(0.62, 'rgba(120,145,180,.45)');
    grad.addColorStop(1, 'rgba(120,145,180,0)');
    g.fillStyle = grad;
    g.fillRect(0, 0, S, S);

    var most = phone ? 28 : 70;
    var flakes = [];
    function flake(top) {
      var r = 2 + Math.random() * 3.5;
      return {
        x: Math.random() * W,
        y: top ? -12 - Math.random() * 40 : Math.random() * window.innerHeight,
        d: r * 3.2,                                   // drawn size, px
        vy: (0.8 + r * 0.4 + Math.random() * 0.6) * 60,  // px per second
        sway: Math.random() * Math.PI * 2,
        swaySpeed: (0.01 + Math.random() * 0.02) * 60,
        a: 0.75 + Math.random() * 0.25
      };
    }
    for (var i = 0; i < most; i++) flakes.push(flake(false));

    var last = performance.now();
    function tick(now) {
      var dt = Math.min(0.05, (now - last) / 1000);
      last = now;
      var view = window.innerHeight;
      ctx.clearRect(0, 0, W, H);
      for (var i = 0; i < flakes.length; i++) {
        var f = flakes[i];
        f.sway += f.swaySpeed * dt;
        f.y += f.vy * dt;
        f.x += Math.sin(f.sway) * 36 * dt;
        if (f.y - f.d > view) { flakes[i] = flake(true); continue; }
        ctx.globalAlpha = f.a;
        ctx.drawImage(sprite, f.x - f.d / 2, f.y - f.d / 2, f.d, f.d);
      }
      ctx.globalAlpha = 1;
      requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }

  // Only once the page itself is up, and the browser has a moment to spare.
  function soon() {
    if (window.requestIdleCallback) requestIdleCallback(begin, { timeout: 2500 });
    else setTimeout(begin, 600);
  }
  if (document.readyState === 'complete') soon();
  else window.addEventListener('load', soon, { once: true });
})();
</script>
@endsection
