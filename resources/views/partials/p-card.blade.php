{{-- A design on a catalogue card: its picture, name, price and the way to fill it in. --}}
@php
  /* Always the design's own page: if it is not drawn yet, that page says so
     — a card that leads back to the list it sits in reads as broken. */
  $link = lroute('products.customize', $product->slug);
  // The first cards are what a phone paints first. Hidden behind lazy loading
  // and a fade, that picture is fetched late and counted later still, which is
  // the page's largest paint. The ones above the fold are asked for at once
  // and start visible; the rest behave as before.
  $first = ($first ?? false);
@endphp
<div class="p-card{{ $first ? '' : ' reveal' }}">
  <a href="{{ $link }}" class="p-card-media">
    @if($product->tag)<span class="tag">{{ $product->tag }}</span>@endif
    {{-- Counted from the orders themselves, so the flame moves to whatever is
         selling now instead of sitting where somebody once put it. --}}
    @if(\App\Support\BestSellers::has($product->id))
      <span class="p-hot" title="{{ __('Ən çox sifariş olunanlardan') }}">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M13.5 2c.3 3-1 4.6-2.4 6.1C9.6 9.7 8 11.3 8 14a6 6 0 0 0 12 0c0-3.6-2.4-5.6-4-7.3-.4 1.3-1.2 2-2 2.3.3-2.6-.2-5.3-.5-7z"/>
          <path d="M11 22a4 4 0 0 1-1.6-6.6c.1 1 .7 1.7 1.5 2.1-.2-1.6.4-3 1.6-4 .2 1.4 1 2 1.8 2.6A4 4 0 0 1 11 22z" opacity=".55"/>
        </svg>
        <b>HOT</b>
      </span>
    @endif
    @php $small = $product->catalogImageSmall(); @endphp
    <img src="{{ \App\Support\Media::url($product->catalogImage()) }}"
         @if($small) srcset="{{ \App\Support\Media::url($small) }} 400w, {{ \App\Support\Media::url($product->catalogImage()) }} 1080w"
                     sizes="(max-width: 760px) 45vw, 300px" @endif
         alt="{{ $product->tr('name') }}, {{ \App\Support\DesignSeo::kind($product) }}"
         width="1080" height="1350" decoding="async"
         @if($first) fetchpriority="high" @else loading="lazy" @endif>
  </a>
  <div class="p-card-body">
    <h3>{{ $product->tr('name') }}</h3>
    {{-- Two lines, and the rest behind «Ətraflı». The whole text stays in the
         page, so search engines read all of it; only the eye is spared. --}}
    @php $desc = $product->tr('description') ?: __($product->categoryLabel()); @endphp
    <p class="pc-desc">{{ $desc }}</p>
    @if(mb_strlen($desc) > 70)
      <button type="button" class="pc-more" aria-expanded="false" data-more="{{ __('Ətraflı') }}" data-less="{{ __('Gizlət') }}">{{ __('Ətraflı') }}</button>
    @endif
    <div class="p-card-foot">
      <span class="p-card-price">{{ $product->priceFrom() ? __(':price-dan', ['price' => \App\Support\Price::format($product->priceFrom())]) : __('Qiymət sorğu ilə') }}</span>
      <a href="{{ $link }}" class="p-card-link">{{ $product->category === \App\Support\MiniBox::CATEGORY ? __('Sifariş et') : ($product->isCustomizable() ? __('Fərdiləşdir') : __('Önizlə')) }} <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    </div>
  </div>
</div>
@once
<script>
/* «Ətraflı» under a card's words opens them in full, and closes them again. */
document.addEventListener('click', function (e) {
  var b = e.target.closest && e.target.closest('.pc-more');
  if (!b) return;
  var p = b.previousElementSibling, open = !p.classList.contains('open');
  p.classList.toggle('open', open);
  b.setAttribute('aria-expanded', open ? 'true' : 'false');
  b.textContent = open ? b.dataset.less : b.dataset.more;
});
</script>
@endonce
