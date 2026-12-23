@extends('layouts.app')

@php
  $seoImage = \App\Support\Media::url($product->catalogImage());
  // Google shows about 155 characters. Str::limit() used to cut at an exact
  // count, mid-word, and then the sentence below was glued on top — so every
  // design page offered a broken word and lost its delivery promise off the
  // end. Cut on a space, and only as far as the tail leaves room for.
  // And only what this design has room for: an Alyonka box takes a photo and
  // no words, a star map takes neither a photo nor, sometimes, a word.
  $seoPhoto = $product->photoSlots->contains(fn ($s) => $s->needsUpload());
  $seoTail = ' ' . match (true) {
      $seoPhoto && $product->textSlots->isNotEmpty() => __('Şəklinizi və sözlərinizi əlavə edin, Bakıda çatdırılma.'),
      $seoPhoto => __('Şəklinizi əlavə edin, Bakıda çatdırılma.'),
      default => __('Onlayn sifariş, Bakıda çatdırılma.'),
  };
  $seoIntro = \App\Support\Seo::snippet($product->tr('description'), 155 - mb_strlen($seoTail));
  $seoText = \App\Support\DesignSeo::miniText($product) ?? ($seoIntro !== ''
      ? $seoIntro . $seoTail
      : '«' . $product->tr('name') . '» ' . __('dizaynında fərdi şokolad qutusu: şəklinizi və sözlərinizi əlavə edin, önizləməni dərhal görün')
        . ($product->price ? ', ' . \App\Support\Price::format($product->priceFrom()) . '-dan' : '')
        . '. ' . __('Ad günü və sevdiklərinizə hədiyyə, Bakıda çatdırılma.'));

  // What a box actually costs: the box plus the cheapest bar that has to go
  // in it. The offer says the same, so the marked-up price is one a customer
  // can really pay. A xonça box holds no bar from the shelf, so for one of
  // those the box is the whole price - and the offer Google reads must say
  // so too, or the shop advertises a figure nobody is charged.
  /* A mini box is sold as it is: no bar to choose, no wrap, no letter, no
     live photo. Those offers are left off its page. */
  $mini = $product->category === \App\Support\MiniBox::CATEGORY;
  $chocFrom = $product->needsChocolate()
      ? $chocolates->pluck('price')->filter(fn ($p) => $p > 0)
      : collect();
  $priceFrom = $product->price ? (float) $product->price + (float) ($chocFrom->min() ?? 0) : null;
  $priceTo = $product->price ? (float) $product->price + (float) ($chocFrom->max() ?? 0) : null;
@endphp
@section('title', \App\Support\DesignSeo::title($product) . ' | Nefis')
@section('meta_description', $seoText)
@if($seoImage)
  @section('og_image', $seoImage)
@endif
@section('og_type', 'product')

@push('head')
  {{-- The first view's own pictures. Their addresses are otherwise buried in
       a data block near the end of a very long document, so nothing starts
       fetching them until the whole page has been read. --}}
  @php
    $firstView = $viewData[0] ?? null;
    $firstArt = array_values(array_filter(array_unique([
        $firstView['bg'] ?? null,
        $firstView['url'] ?? null,
        ...array_map(fn ($l) => $l['url'] ?? null, array_merge(
            $firstView['layers']['below'] ?? [], $firstView['layers']['above'] ?? [])),
    ])));
  @endphp
  @foreach(array_slice($firstArt, 0, 3) as $art)
    <link rel="preload" as="image" fetchpriority="high" href="{{ $art }}">
  @endforeach
  {{-- The faces the designs are lettered in; a slot without a file of its own
       is drawn in one of these by name. --}}
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700&family=Great+Vibes&family=Poppins:wght@600&family=Titan+One&family=Bungee&family=Fredoka:wght@500;600&family=Sacramento&family=Creepster&family=Source+Sans+3:wght@400;600&family=Orbitron:wght@600;800&family=Anton&family=Cinzel:wght@400;700&family=Bangers&family=Luckiest+Guy&family=Oswald:wght@500;700&family=Bevan&family=Archivo+Black&family=Caveat:wght@600&family=Pacifico&family=Montserrat:wght@300;500&display=swap" rel="stylesheet">
@endpush


@push('jsonld')
  {{ \App\Support\Seo::jsonLd(['@graph' => array_values(array_filter([
      /* A half-described product is worse than none: Search Console reports
         it as broken rather than ignoring it. So a design with no poster or
         no price is simply left out of the markup. */
      ($seoImage && $priceFrom) ? [
          '@type' => 'Product',
          'name' => \App\Support\DesignSeo::title($product),
          'image' => [$seoImage],
          '@id' => lroute('products.customize', $product->slug) . '#product',
          'description' => $product->tr('description') && ! $mini ? (string) $product->tr('description') : $seoText,
          'sku' => 'nefis-' . $product->id,
          /* Google's own code for «Candy & Chocolate», and nothing beside
             it: the shop's words here, alone or with the code, are what
             Search Console reports as an invalid value in «category». */
          'category' => [
              '@type' => 'CategoryCode',
              'inCodeSet' => 'https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt',
              'codeValue' => '4748',
          ],
          'brand' => ['@type' => 'Brand', 'name' => 'Nefis'],
          /* One Offer, not an AggregateOffer.
             A bar always goes inside, so the box alone is not a price anyone
             pays, and the markup used to state the whole range instead. But
             Google accepts an AggregateOffer only where several merchants
             sell the same thing — here there is one seller and a set of
             variants — and it reads such an offer as having no price at all.
             That is what «Данные о товарах продавца» was reporting, and
             because the offer node itself was thrown away, the shipping and
             returns nested inside it were reported missing too.
             The price given is the one the page headlines: the cheapest
             complete box, bar included. */
          'offers' => [
              '@type' => 'Offer',
              'url' => lroute('products.customize', $product->slug),
              'priceCurrency' => 'AZN',
              'price' => number_format($priceFrom, 2, '.', ''),
              // Both ends of the window the price holds for. Computed, never
              // literals: a date that has passed silently takes the listing
              // down. Google asks for the second and merely likes the first,
              // which was the one yellow mark left on the offer.
              'validFrom' => now()->toDateString(),
              'priceValidUntil' => now()->addYear()->toDateString(),
              'availability' => 'https://schema.org/InStock',
              'itemCondition' => 'https://schema.org/NewCondition',
              // Named here rather than pointed at: the node carrying
              // #store is built on the home page, not on this one, so the
              // reference had nothing to resolve against.
              'seller' => [
                  '@type' => 'Organization',
                  'name' => \App\Support\Seo::SHOP,
                  'url' => url('/'),
              ],
              // Google asks every offer these two as well.
              'shippingDetails' => \App\Support\Seo::shipping(),
              'hasMerchantReturnPolicy' => \App\Support\Seo::returns(),
          ],
      ] : null,
      \App\Support\Seo::breadcrumbs([
          [__('Ana səhifə'), lroute('home')],
          [__('Dizaynlar'), lroute('designs.index')],
          [$product->tr('name'), lroute('products.customize', $product->slug)],
      ]),
  ]))]) }}
@endpush

@php
  $photoSlots = $product->photoSlots;

  /* The star map's window, if this design has one: what it offers the
     customer to change, and how it looks before he changes anything. Read
     both by the markup below and by the scripts at the foot of the page. */
  /* A window holding the sky fills itself. Only a window the customer has
     to put a picture in keeps the button shut. */
  $needsPhoto = $photoSlots->contains(fn ($s) => $s->needsUpload());
  // Not for sale until the owner has priced it: the box line reads
  // «sorğu ilə» and the basket would have counted it as nothing.
  $noPrice = ! $product->price;
  $skySlot = $photoSlots->first(fn ($s) => $s->isSky());
  $skyOffers = $skySlot?->skyChoices() ?? [];
  $skyLook = $skySlot?->skyDefaults() ?? \App\Support\Sky::LOOK;
  $skyExtras = (bool) ($skyLook['labels'] || $skyLook['milky'] || array_intersect(['labels', 'milky'], $skyOffers));
  /* The map window, if this design has one: the same three questions as the
     sky — what the customer may change, and how it looks before he does. */
  $mapSlot = \App\Support\StreetMap::slot($product);
  $mapOffers = $mapSlot?->mapChoices() ?? [];
  $mapLook = $mapSlot?->mapDefaults() ?? \App\Support\StreetMap::LOOK;
  // The date is only asked for when a caption on the box is waiting for one.
  $mapWantsDate = $mapSlot && $product->textSlots->contains(
      fn ($t) => in_array($t->auto, ['date', 'date_long'], true)
  );
  // Does this design cut faces out? The preview turns between the front and
  // the other angles, so a cut-out window on any of them counts.
  $cutsFaces = $photoSlots->contains(fn ($slot) => $slot->cutout)
      || $product->angles->contains(fn ($angle) => $angle->photoSlots->contains(fn ($slot) => $slot->cutout));
  /* Whether a face has to be found at all. Only a window the customer uploads
     into can have one: the zodiac boxes and the round location boxes are oval
     too, but they fill themselves from the sky or the map, and pulling a face
     detector onto those pages cost every visitor 300 KB for nothing. */
  $findsFaces = $cutsFaces || $photoSlots->contains(
      fn ($slot) => $slot->needsUpload() && $slot->shape === 'ellipse'
  ) || $product->angles->contains(
      fn ($angle) => $angle->photoSlots->contains(
          fn ($slot) => $slot->needsUpload() && $slot->shape === 'ellipse'
      )
  );
  $textSlots = $product->textSlots;
@endphp

@section('page_style')
  .slot-block [hidden]{ display:none !important; }
  .map-hits{ list-style:none; margin:.4rem 0 0; padding:0; border:1px solid var(--line);
    border-radius:12px; overflow:hidden; background:var(--card); }
  .map-hits li{ padding:.6rem .8rem; cursor:pointer; font-size:.92rem; line-height:1.35;
    border-bottom:1px solid var(--line); }
  .map-hits li:last-child{ border-bottom:0; }
  .map-hits li:hover, .map-hits li[aria-selected="true"]{ background:var(--sand); }
  #map-chosen:not(:empty){ color:var(--gold); font-weight:600; }
  .slot-block{ border-top:1px solid var(--line); padding-top:1.25rem; }
  .slot-block:first-of-type{ border-top:none; padding-top:0; }
  /* The photograph's own controls, under the preview rather than in the form.
     Hidden until a picture is in: an empty row would be another question for
     a customer who is already unsure what the box above is showing. */
  .ptools{ margin-top:1rem; }
  .ptools [hidden]{ display:none !important; }
  .ptools-head{ font-size:.8125rem; font-weight:600; color:var(--cocoa-soft); margin-bottom:.4rem; }
  .ptools .zoom-row{ margin-top:0; }
  .ptools .fix-bg{ margin-top:.6rem; }
  /* Scrolled to, never behind the bar at the top of the page. */
  .stage{ scroll-margin-top:5rem; }
  /* A mini box on a tablet: its narrow picture and the short form side by
     side, rather than the picture alone filling the first screen. */
  @media (min-width:640px) and (max-width:959px){
    .customizer.is-tall{ grid-template-columns:minmax(0, .8fr) minmax(0, 1.2fr); gap:1.75rem; align-items:start; }
    .customizer.is-tall > :first-child{ position:sticky; top:6rem; align-self:start; }
  }
  .spotify-pick{ border-top:1px solid var(--line); padding-top:1.25rem; }
  .spotify-pick .opt{ font-weight:400; opacity:.6; font-size:.85em; }
  .spotify-pick input{ width:100%; }
  .spotify-pick .slot-hint.bad{ color:#c2410c; }
  /* The song, shown the way the box will wear it: the code on its own white
     tile, the fire of the rest of the page around the card. */
  .spotify-shown{ position:relative; isolation:isolate; margin-top:.85rem; padding:.85rem .95rem 1rem;
    border-radius:1rem; display:flex; flex-direction:column; gap:.6rem;
    background:linear-gradient(150deg, rgba(29,185,84,.10), rgba(255,132,1,.10) 60%, transparent),
               var(--card, rgba(255,255,255,.04)); animation:sp-in .45s var(--ease, ease) both; }
  .spotify-shown[hidden]{ display:none; }
  @keyframes sp-in{ from{ opacity:0; transform:translateY(.4rem) scale(.985); } }
  .sp-top{ display:flex; align-items:center; gap:.5rem; font-size:.9rem; }
  .sp-mark{ width:1.35rem; height:1.35rem; flex:none; }
  .sp-ok{ opacity:.65; font-size:.82rem; }
  .sp-open{ margin-left:auto; font-size:.82rem; font-weight:600; text-decoration:underline;
    background:var(--flame-grad); -webkit-background-clip:text; background-clip:text; color:transparent;
    text-decoration-color:#F86E17; }
  .sp-tile{ background:#fff; border-radius:.7rem; padding:.55rem .7rem; display:flex; justify-content:center;
    box-shadow:0 10px 24px -16px rgba(0,0,0,.75); }
  .sp-tile img{ display:block; width:100%; max-width:18rem; height:auto; }
  .sp-note{ font-size:.8rem; opacity:.72; line-height:1.4; }
  @media (prefers-reduced-motion:reduce){ .spotify-shown{ animation:none; } }
  .ptools .rotate-row{ margin-top:.5rem; }
  .flip-btn[aria-pressed="true"]{ background:var(--flame-grad, #F86E17); color:#fff; border-color:transparent; }
  .rotate-reset{
    flex:none; width:2rem; height:2rem; border-radius:50%; border:1px solid var(--line);
    background:var(--paper); color:var(--cocoa); font-size:.9rem; line-height:1;
  }
  .rotate-reset:hover{ border-color:var(--gold); }
  .slot-hint{ font-size:.8125rem; color:var(--cocoa-soft); margin-top:.5rem; }
  .add-hint{ font-size:.8125rem; color:var(--cocoa-soft); text-align:center; margin:.6rem 0 0; }
  .add-hint.bad{ color:#c2410c; font-weight:600; }
  .lead-note{ display:flex; gap:.75rem; align-items:flex-start; margin-bottom:1.25rem; padding:.85rem 1rem;
    border:1px solid rgba(250,117,18,.35); border-radius:.9rem;
    background:linear-gradient(120deg, rgba(255,132,1,.12) 0%, rgba(240,84,32,.06) 60%, transparent 100%); }
  .lead-note .ln-ico{ flex:none; width:2rem; height:2rem; display:grid; place-items:center; border-radius:.65rem;
    background:var(--flame-grad); color:#fff; font-size:1rem; }
  .lead-note p{ margin:0; font-size:.8125rem; line-height:1.5; color:var(--cocoa-soft); }
  .lead-note b{ color:var(--cocoa); }
  .lead-note a{ color:var(--flame-2); font-weight:600; text-decoration:underline; }
  .angle-thumb canvas{ width:100%; height:100%; object-fit:cover; display:block; }
  textarea.text-input{ resize:vertical; }
  .wrap-block{ display:flex; flex-direction:column; gap:.6rem; }
  .wrap-open .wrap-none{ margin-top:.5rem; }
  .wrap-none{ display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.7rem .9rem; margin:0;
    border:1.5px solid var(--line); border-radius:.9rem; background:linear-gradient(140deg, var(--paper), var(--cream-2));
    cursor:pointer; font-weight:600; font-size:.875rem; position:relative;
    transition:border-color .25s, box-shadow .25s, transform .25s var(--ease); }
  .wrap-none:hover{ border-color:rgba(250,117,18,.45); transform:translateY(-1px); }
  .wrap-none b{ font-size:.8rem; color:var(--cocoa-soft); font-weight:600; }
  .wrap-none input, .wrap-swatch input{ position:absolute; opacity:0; pointer-events:none; }
  .wrap-none:has(input:checked){ border-color:var(--flame); background:linear-gradient(140deg, #FFF7EF, #FFE9D6);
    box-shadow:0 0 0 3px rgba(250,117,18,.18), 0 12px 24px -18px var(--flame-shadow); }
  .wrap-open{ margin:0; }
  .wrap-open > summary{ list-style:none; cursor:pointer; display:flex; align-items:center; gap:.6rem;
    padding:.7rem .9rem; border:1.5px solid rgba(250,117,18,.5); border-radius:.9rem; font-weight:600; font-size:.875rem;
    color:var(--cocoa); background:linear-gradient(140deg, #FFF7EF, #FFE9D6); transition:background .25s, border-color .25s; }
  .wrap-open > summary > span{ flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .wrap-open > summary > b{ font-size:.8rem; font-weight:700; color:var(--flame-2); }
  .wrap-open > summary::-webkit-details-marker{ display:none; }
  .wrap-open > summary:hover{ border-color:var(--flame); }
  .wrap-open > summary svg{ width:1rem; height:1rem; transition:transform .3s var(--ease); }
  .wrap-open[open] > summary svg{ transform:rotate(180deg); }
  .wrap-group{ border:1px solid var(--line); border-radius:1rem; padding:1rem .8rem .85rem; position:relative; margin-top:.5rem;
    background:linear-gradient(150deg, var(--paper), var(--cream-2)); }
  .wrap-price{ position:absolute; top:-.7rem; right:.8rem; background:var(--flame-grad); box-shadow:0 8px 16px -10px var(--flame-shadow); color:#fff; font-weight:800; font-size:.8rem;
    padding:.15rem .6rem; border-radius:999px; }
  /* Each paper is shown as a little wrapped parcel: it stands at a slight
     angle on its own shadow, the ribbons cross in a knot, and a sheen runs
     over the paper when the cursor passes. */
  .wrap-swatches{ display:grid; grid-template-columns:repeat(auto-fill, minmax(5.4rem, 1fr)); gap:.9rem .8rem; padding-top:.2rem; }
  .wrap-swatch{ position:relative; display:flex; flex-direction:column; align-items:center; gap:.45rem; margin:0; cursor:pointer; font-weight:400;
    perspective:600px; }
  .wrap-new{ position:absolute; top:-.35rem; left:-.3rem; z-index:4; margin:0; pointer-events:none; }
  .wrap-swatch .sw{ position:relative; width:100%; aspect-ratio:3/4; border-radius:.55rem; background-size:60px auto; background-repeat:repeat;
    border:2px solid transparent; overflow:hidden; transform:rotate(-2.5deg);
    box-shadow:0 10px 18px -12px rgba(58,38,23,.55), 0 2px 4px rgba(58,38,23,.12);
    transition:transform .4s var(--ease), box-shadow .4s var(--ease), border-color .25s; }
  /* the paper's own fold: a soft light down one side */
  .wrap-swatch .sw::before{ content:''; position:absolute; inset:0; z-index:1; pointer-events:none;
    background:linear-gradient(105deg, rgba(255,255,255,.35) 0%, transparent 38%, rgba(58,38,23,.12) 100%); }
  /* the sheen that passes over it */
  .wrap-swatch .sw::after{ content:''; position:absolute; top:-30%; bottom:-30%; left:-60%; width:45%; z-index:3; pointer-events:none;
    background:linear-gradient(90deg, transparent, rgba(255,255,255,.65), transparent); transform:skewX(-18deg) translateX(0);
    transition:transform .7s var(--ease); }
  .wrap-swatch:hover .sw::after{ transform:skewX(-18deg) translateX(420%); }
  .wrap-swatch .sw i{ position:absolute; left:50%; top:0; bottom:0; width:12%; transform:translateX(-50%); background:var(--rb); opacity:.95; z-index:2; }
  .wrap-swatch .sw i::after{ content:''; position:absolute; left:-350%; right:-350%; top:42%; height:9%; background:var(--rb); }
  /* the knot where the two ribbons meet */
  .wrap-swatch .sw i::before{ content:''; position:absolute; left:50%; top:46.5%; width:230%; height:16%; transform:translate(-50%,-50%);
    border-radius:50%; background:var(--rb); box-shadow:inset 0 0 0 1px rgba(255,255,255,.45); }
  .wrap-swatch:hover .sw{ transform:rotate(1.5deg) translateY(-5px) scale(1.04);
    box-shadow:0 18px 26px -14px rgba(58,38,23,.5), 0 3px 6px rgba(58,38,23,.14); }
  .wrap-swatch:has(input:checked) .sw{ border-color:var(--flame); transform:rotate(0deg) translateY(-3px) scale(1.04);
    box-shadow:0 0 0 3px rgba(250,117,18,.25), 0 16px 26px -14px var(--flame-shadow); }
  .wrap-swatch:has(input:checked)::after{ content:'✓'; position:absolute; top:-.35rem; right:-.15rem; width:1.35rem; height:1.35rem; border-radius:50%;
    background:var(--flame-grad); color:#fff; font-size:.75rem; display:grid; place-items:center; z-index:4;
    box-shadow:0 6px 14px -8px var(--flame-shadow), 0 0 0 2px var(--paper); }
  .wrap-swatch:has(input:focus-visible) .sw{ outline:2px solid var(--gold); outline-offset:2px; }
  .wrap-swatch .nm{ font-size:.74rem; line-height:1.25; text-align:center; color:var(--cocoa-soft); transition:color .25s; }
  .wrap-swatch:hover .nm, .wrap-swatch:has(input:checked) .nm{ color:var(--cocoa); font-weight:600; }
  .wrap-preview{ border:1px solid var(--line); border-radius:.9rem; padding:.5rem .75rem 1rem; background:radial-gradient(ellipse at 50% 30%, var(--cream-2), transparent 70%); }
  .wrap-preview[hidden]{ display:none; }
  .wrap-preview{ cursor:zoom-in; }
  /* A ready package: what is in the box, said once, instead of four
     questions the shop has already answered for him. */
  .bundle-card{ border:1px solid var(--gold); border-radius:1rem; padding:.9rem 1rem; margin:0 0 1rem;
    background:linear-gradient(180deg, rgba(240,84,32,.07), transparent 70%); }
  .bundle-head{ display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; margin-bottom:.55rem; }
  .bundle-head b{ font-size:1.02rem; }
  .bundle-tag{ font-size:.7rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase;
    background:var(--flame); color:#fff; border-radius:999px; padding:.18rem .55rem; }
  .bundle-has{ list-style:none; margin:0 0 .5rem; padding:0; display:grid; gap:.3rem; }
  .bundle-has li{ font-size:.9rem; }
  .bundle-card .slot-hint{ margin:0; }
  /* The same row as a switch, but there is nothing to switch. */
  .letter-toggle.is-set{ display:flex; align-items:center; gap:.6rem; font-weight:600; font-size:.9rem; }
  .letter-toggle.is-set b{ margin-left:auto; font-size:.78rem; color:var(--cocoa-soft); font-weight:700;
    text-transform:uppercase; letter-spacing:.03em; }
  .price-sum s{ opacity:.55; font-weight:400; margin-right:.35rem; }

  .letter-block{ position:relative; overflow:hidden; border:1px solid var(--line); border-radius:1rem; padding:.85rem .95rem;
    background:linear-gradient(150deg, var(--paper), var(--cream-2));
    transition:border-color .25s, box-shadow .3s, transform .3s var(--ease); }
  .letter-block:hover{ border-color:rgba(250,117,18,.4); transform:translateY(-1px); }
  .letter-block:has(.letter-toggle input:checked){ border-color:rgba(250,117,18,.55);
    box-shadow:0 14px 30px -22px var(--flame-shadow); }
  .letter-toggle{ display:flex; align-items:center; gap:.6rem; margin:0; cursor:pointer; font-weight:600; font-size:.9rem; }
  /* The shop's own tick: a soft square that fills with the logo's orange. */
  .letter-toggle input{ appearance:none; -webkit-appearance:none; position:relative; flex:none; margin:0; cursor:pointer;
    width:1.4rem; height:1.4rem; border-radius:.5rem; border:1.5px solid var(--line); background:var(--paper);
    transition:background .25s, border-color .25s, box-shadow .25s, transform .2s var(--ease); }
  .letter-toggle input:hover{ border-color:var(--flame); transform:scale(1.05); }
  .letter-toggle input::after{ content:''; position:absolute; left:50%; top:45%; width:.34rem; height:.66rem;
    border:solid #fff; border-width:0 2px 2px 0; transform:translate(-50%,-55%) rotate(45deg) scale(.4); opacity:0;
    transition:opacity .18s, transform .3s var(--ease); }
  .letter-toggle input:checked{ background:var(--flame-grad); border-color:transparent;
    box-shadow:0 8px 16px -9px var(--flame-shadow); }
  .letter-toggle input:checked::after{ opacity:1; transform:translate(-50%,-55%) rotate(45deg) scale(1); }
  .letter-toggle input:focus-visible{ outline:2px solid var(--flame); outline-offset:2px; }
  .letter-toggle span{ flex:1; }
  .letter-toggle b{ font-size:.8rem; font-weight:800; color:#fff; background:var(--flame-grad); padding:.15rem .5rem; border-radius:999px;
    box-shadow:0 6px 14px -8px var(--flame-shadow); }
  .letter-fields{ display:grid; grid-template-columns:7.5rem 1fr; gap:1rem; margin-top:.9rem; align-items:start; }
  .letter-fields[hidden]{ display:none; }
  .letter-mini .polaroid{ max-width:7.5rem; }
  .letter-inputs{ display:flex; flex-direction:column; gap:.5rem; min-width:0; }
  .letter-file{ display:block; border:1.5px dashed rgba(250,117,18,.45); border-radius:.75rem; padding:.65rem; text-align:center; cursor:pointer;
    background:rgba(255,236,219,.45); transition:border-color .25s, background .25s;
    font-weight:600; font-size:.85rem; margin:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .letter-file:hover{ border-color:var(--flame); background:rgba(255,236,219,.85); }
  /* Out of sight but still a control: display:none cannot be focused, and a
     browser that cannot point at a required field refuses the form in silence. */
  .letter-file input{ position:absolute; width:1px; height:1px; opacity:0; pointer-events:none; }
  .wrap-preview-name small{ display:block; font-weight:500; font-size:.72rem; color:var(--cocoa-faint); margin-top:.15rem; }
  .wrap-preview .gift{ max-width:15rem; margin-inline:auto; }
  .wrap-preview-name{ text-align:center; font-size:.85rem; font-weight:600; color:var(--cocoa); margin:0; }

  .choc-brands{ display:flex; flex-wrap:wrap; gap:.4rem; margin:.6rem 0 .25rem; }
  .choc-brand{
    position:relative; white-space:nowrap;
    display:inline-flex; align-items:center; gap:.35rem; padding:.4rem .8rem; border-radius:999px;
    border:1px solid var(--line); background:var(--paper); color:var(--cocoa-soft);
    font-size:.8125rem; font-weight:600; line-height:1.2; transition:background .2s, color .2s, border-color .2s, box-shadow .2s;
  }
  .choc-brand span{ font-size:.6875rem; font-weight:700; opacity:.6; }
  .choc-brand:hover{ border-color:var(--gold); color:var(--cocoa); }
  .choc-brand.active{ background:var(--cocoa); color:var(--cream); border-color:var(--cocoa); }
  .choc-brand:focus-visible{ outline:2px solid var(--gold); outline-offset:2px; }
  /* Thumb-sized on a phone. */
  @media (max-width: 560px){ .choc-brand{ padding:.55rem .85rem; } }
  /* Thirty brands held half the page. Eight stay out; the rest wait behind
     a button shaped like the one that opens a brand's own bars below. */
  .choc-brands.is-folded .choc-brand.is-more{ display:none; }
  .brand-more{
    display:flex; align-items:center; justify-content:center; gap:.45rem; width:100%;
    margin:.15rem 0 .25rem; padding:.65rem 1rem; border-radius:999px; cursor:pointer;
    border:1.5px solid var(--line); background:var(--paper); color:var(--cocoa);
    font:inherit; font-size:.9375rem; font-weight:600;
    transition:border-color .2s, background .2s;
  }
  .brand-more:hover{ border-color:rgba(250,117,18,.55); background:var(--cream-2); }
  .brand-more:focus-visible{ outline:2px solid var(--gold); outline-offset:2px; }
  .brand-more b{ font-weight:800; color:var(--gold-deep); }
  .brand-more svg{ width:1.15rem; height:1.15rem; transition:transform .25s var(--ease); }
  .brand-more[aria-expanded="true"] svg{ transform:rotate(180deg); }
  .brand-more[aria-expanded="true"] .l, .brand-more:not([aria-expanded="true"]) .m{ display:none; }
  /* The owner's top brands (Milka, Alpen Gold…): orange, with a slow glow. */
  .choc-brand.top{ background:linear-gradient(135deg, #FB923C, #EA580C); border-color:#F97316; color:#fff; box-shadow:0 0 10px rgba(249,115,22,.4); }
  .choc-brand.top span{ opacity:.85; }
  .choc-brand.top:hover{ color:#fff; border-color:#FDBA74; box-shadow:0 0 16px rgba(249,115,22,.6); }
  .choc-brand.top.active{ background:linear-gradient(135deg, #FB923C, #EA580C); color:#fff; border-color:#FDBA74;
    box-shadow:0 0 0 2px var(--paper), 0 0 0 4px #F97316, 0 0 18px rgba(249,115,22,.55); }
  .choc-brand.top:not(.active){ animation:choc-glow 2.6s ease-in-out infinite; }
  @keyframes choc-glow{ 50%{ box-shadow:0 0 18px rgba(249,115,22,.7); } }
  @media (prefers-reduced-motion: reduce){ .choc-brand.top:not(.active){ animation:none; } }
  /* The brand the chosen bar is in, so the choice is not lost when browsing another brand. */
  .choc-brand.has-pick::after{ content:''; position:absolute; top:-.1rem; right:-.1rem; width:.6rem; height:.6rem; border-radius:50%;
    background:var(--gold); box-shadow:0 0 0 2px var(--paper); }
  .choc-group{ margin-top:.25rem; }
  .choc-group[hidden]{ display:none; }
  .choc-error{ margin:.5rem 0 0; font-size:.875rem; font-weight:600; color:#dc2626; }
  .choc-error[hidden]{ display:none; }
  .sum-name{ min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .choc-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(8.5rem, 1fr)); gap:.625rem; margin-top:.5rem; }
  /* Folded: six bars on a phone, nine on a wide screen, the rest behind the button. */
  .choc-group:not(.open) .choc-grid > .choc-card:nth-child(n+7){ display:none; }
  @media (min-width:700px){ .choc-group:not(.open) .choc-grid > .choc-card:nth-child(n+10){ display:none; } }
  .choc-more{ display:flex; align-items:center; justify-content:center; gap:.4rem; width:100%; margin-top:.6rem;
    padding:.6rem 1rem; border:1.5px solid var(--line); border-radius:999px; background:var(--paper);
    color:var(--cocoa); font:inherit; font-size:.875rem; font-weight:600; cursor:pointer;
    transition:border-color .2s, background .2s; }
  .choc-more:hover{ border-color:rgba(250,117,18,.55); }
  .choc-more b{ font-weight:700; color:var(--cocoa-soft); }
  .choc-more svg{ width:1.05rem; height:1.05rem; transition:transform .25s var(--ease); }
  .choc-group.open .choc-more svg{ transform:rotate(180deg); }
  .choc-group.open .choc-more .m, .choc-group:not(.open) .choc-more .l{ display:none; }
  .choc-card{ position:relative; display:flex; flex-direction:column; gap:.3rem; padding:.6rem; border:1.5px solid var(--line); border-radius:.9rem;
    background:var(--paper); cursor:pointer; margin:0; font-weight:400;
    transition:border-color .25s, box-shadow .3s, transform .3s var(--ease); }
  .choc-card:hover{ border-color:rgba(250,117,18,.55); transform:translateY(-2px);
    box-shadow:0 0 0 3px rgba(250,117,18,.12), 0 12px 24px -16px var(--flame-shadow); }
  .choc-card input{ position:absolute; opacity:0; pointer-events:none; }
  .choc-card:has(input:checked){ border-color:var(--flame); box-shadow:0 0 0 3px rgba(250,117,18,.2); }
  .choc-card:has(input:checked)::after{ content:'✓'; position:absolute; top:.4rem; right:.5rem; width:1.4rem; height:1.4rem; border-radius:50%;
    background:var(--flame-grad); color:#fff; font-size:.8rem; display:grid; place-items:center;
    box-shadow:0 6px 14px -8px var(--flame-shadow); }
  .choc-card:has(input:focus-visible){ outline:2px solid var(--gold); outline-offset:2px; }
  .choc-pic{ aspect-ratio:1/1; display:grid; place-items:center; border-radius:.6rem; background:#fff; overflow:hidden; font-size:2rem; }
  .choc-pic img{ width:100%; height:100%; object-fit:contain; }
  .choc-name{ font-size:.8125rem; line-height:1.3; color:var(--cocoa); }
  .choc-meta{ display:flex; justify-content:space-between; align-items:baseline; gap:.3rem; font-size:.75rem; color:var(--cocoa-soft); margin-top:auto; }
  .choc-meta b{ color:var(--gold-deep); font-size:.875rem; }
  /* The count and the hurry stand side by side. */
  .qty-row{ display:flex; flex-wrap:wrap; align-items:flex-end; gap:1rem; }
  .qty-row > div{ flex:none; }
  .qty-row input[type="number"]{ max-width:7rem; }
  .qty-row .rush-pick{ flex:1 1 15rem; min-width:0; }
  .rush-pick{ display:flex; align-items:center; gap:.75rem; margin:0; padding:.6rem .8rem; cursor:pointer;
    border:1.5px solid var(--line); border-radius:.9rem; background:linear-gradient(140deg, var(--paper), var(--cream-2));
    transition:border-color .25s, box-shadow .3s, transform .3s var(--ease); }
  .rush-pick:hover{ border-color:rgba(250,117,18,.45); transform:translateY(-1px); }
  .rush-pick input{ position:absolute; opacity:0; width:0; height:0; }
  .rush-box{ flex:none; width:2.2rem; height:2.2rem; border-radius:.7rem; display:grid; place-items:center; font-size:1rem;
    background:var(--cream-2); transition:background .25s, transform .25s var(--ease), box-shadow .25s; }
  .rush-text{ flex:1; min-width:0; }
  .rush-text b{ display:block; font-size:.875rem; }
  .rush-text small{ display:block; font-size:.75rem; color:var(--cocoa-soft); margin-top:.1rem; }
  .rush-fee{ flex:none; font-weight:800; font-size:.75rem; color:#fff; background:var(--flame-grad); padding:.2rem .55rem; border-radius:999px; }
  .rush-pick:has(input:checked){ border-color:var(--flame); background:linear-gradient(140deg, #FFF7EF, #FFE9D6);
    box-shadow:0 0 0 3px rgba(250,117,18,.16); }
  .rush-pick:has(input:checked) .rush-box{ background:var(--flame-grad); transform:scale(1.05); box-shadow:0 8px 16px -10px var(--flame-shadow); }
  .rush-pick:has(input:focus-visible){ outline:2px solid var(--flame); outline-offset:2px; }
  .price-sum{ border:1px solid var(--line); border-radius:.9rem; padding:.75rem 1rem; display:flex; flex-direction:column; gap:.35rem; font-size:.9375rem; }
  .price-sum div{ display:flex; justify-content:space-between; gap:1rem; color:var(--cocoa-soft); }
  .price-sum div[hidden]{ display:none; }
  .price-sum .total{ color:var(--cocoa); font-weight:700; font-size:1.0625rem; border-top:1px solid var(--line); padding-top:.45rem; margin-top:.1rem; }

  /* On a phone the box itself has to be the first thing on the screen.
     The old head — breadcrumbs, the eyebrow, the name, the price and the
     description — filled the whole first screen, and the customer scrolled
     past a design he had not seen yet to reach it. The name and the price
     stay (they are what the page is, and what Google reads); everything
     that only repeats what he already knows steps aside. */
  @media (max-width: 760px){
    .pd-hero{ padding-top:.6rem; }
    .pd-hero .crumbs,
    .pd-hero .eyebrow,
    .pd-hero .lede,
    .pd-hero .occ-chips{ display:none; }
    .pd-hero h1{ font-size:1.45rem; line-height:1.2; }
    .pd-hero .price-from{ margin-top:.2rem; font-size:.95rem; }
    /* And the air the section below keeps for a desktop page. */
    .pd-hero + section{ padding-top:.75rem; }
  }
@endsection

@section('content')
<section class="page-hero pd-hero" style="padding-bottom:0;">
  <div class="wrap">
    <nav class="crumbs" aria-label="{{ __('Səhifənin yeri') }}">
      <a href="{{ lroute('home') }}">{{ __('Ana səhifə') }}</a><span aria-hidden="true">›</span>
      <a href="{{ lroute('designs.index') }}">{{ __('Dizaynlar') }}</a><span aria-hidden="true">›</span>
      <span aria-current="page">{{ $product->tr('name') }}</span>
    </nav>
    @unless($mini)<span class="eyebrow" style="justify-content:center;">{{ __('Fərdiləşdirmə') }}</span>@endunless
    <h1>{{ $product->tr('name') }}</h1>
    @if($priceFrom)
      <p class="price-from">{{ __(':price-dan', ['price' => \App\Support\Price::format($priceFrom)]) }}</p>
    @endif
    @if($product->tr('description'))
      <p class="lede" style="margin-inline:auto;">{{ $product->tr('description') }}</p>
    @endif
    @if($gifts->isNotEmpty())
      {{-- The occasions this design fits: a label, not a way out. The visitor
           has already chosen the design and is about to upload a photo; a row
           of links here only invites them to leave half-way. --}}
      <div class="occ-chips" style="margin-top:1.25rem;">
        <span style="width:100%; font-size:.8125rem; color:var(--cocoa-faint);">{{ __('Bu dizayn bu münasibətlərə uyğundur:') }}</span>
        @foreach($gifts as $gift)
          <span class="occ-chip is-static">{{ $gift->emoji }} {{ $gift->menu_label }}</span>
        @endforeach
      </div>
    @endif
  </div>
</section>

<section>
  <div class="wrap">
    @if(session('status'))
      <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if($errors->any())
      <div class="alert alert-error">
        <ul style="margin:0; padding-left:1.1rem;">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <div class="customizer{{ $mini ? ' is-tall' : '' }}">
      <div>
        @php $firstScene = $viewData[0]['scene'] ?? null; @endphp
        {{-- A very tall picture (a mini box is nearly twice as tall as wide)
             would fill the whole screen at the column's width, so it is kept
             to about one screen's height and centred instead. --}}
        @php $tall = $firstScene && $firstScene['w'] > 0 && $firstScene['h'] / $firstScene['w'] > 1.5; @endphp
        <div class="stage" id="stage" @if($firstScene) style="aspect-ratio: {{ $firstScene['w'] }} / {{ $firstScene['h'] }};@if($tall) max-width:calc(min(70vh, 38rem) * {{ $firstScene['w'] }} / {{ $firstScene['h'] }}); margin-inline:auto;@endif" @endif>
          <canvas id="preview-canvas"></canvas>
          @if(count($viewData) > 1)
            <button type="button" class="angle-arrow prev" id="angle-prev" aria-label="{{ __('Əvvəlki görünüş') }}">‹</button>
            <button type="button" class="angle-arrow next" id="angle-next" aria-label="{{ __('Sonrakı görünüş') }}">›</button>
          @endif
          @include('partials.preview-mark')
        </div>
        @if(count($viewData) > 1)
          <div class="angle-thumbs" id="angle-thumbs">
            @foreach($viewData as $view)
              <button type="button" class="angle-thumb{{ $loop->first ? ' active' : '' }}" data-angle="{{ $loop->index }}"
                      title="{{ $view['label'] ?? $product->tr('name') }}" aria-label="{{ $view['label'] ?? $product->tr('name') }}">
                @if(array_key_exists('scene', $view))
                  {{-- Drawn live, so every thumbnail shows the customer's own box. --}}
                  <canvas></canvas>
                @else
                  <img src="{{ $view['bg'] ?: $view['url'] }}" alt="{{ $view['label'] ?? $product->tr('name') }}">
                @endif
              </button>
            @endforeach
          </div>
        @endif

        {{-- Zooming and turning the photograph, directly under the picture it
             changes. These used to sit far down the form, beside the file
             field, and several customers told the owner they had never
             realised the box above was already showing their own photograph,
             let alone that they could move it. Nothing appears here until a
             photograph is in: an empty row would only be another question. --}}
        @php $photoTools = collect($photoSlots)->filter(fn ($s) => $s->needsUpload()); @endphp
        @if($photoTools->isNotEmpty())
          <div class="photo-tools" id="photo-tools">
            @foreach($photoTools as $index => $slot)
              <div class="ptools" data-slot="{{ $index }}" hidden>
                @if($photoTools->count() > 1)
                  <div class="ptools-head">{{ $loop->iteration }}. {{ $slot->label ? __($slot->tr('label')) : __('Şəkil') }}</div>
                @endif
                <div class="range-row zoom-row" hidden>
                  <span class="lbl">{{ __('Yaxınlaşdır') }}</span>
                  <input type="range" class="zoom-range" min="50" max="500" value="100">
                </div>
                <div class="range-row rotate-row" hidden>
                  <span class="lbl">{{ __('Fırlat') }}</span>
                  <input type="range" class="rotate-range" min="-180" max="180" value="0">
                  <button type="button" class="rotate-reset" title="{{ __('Sıfırla') }}">↺</button>
                  {{-- A face cut from a photo often looks the wrong way round on a
                       drawn body: this turns it over without touching anything else. --}}
                  <button type="button" class="flip-btn" aria-pressed="false" title="{{ __('Güzgü') }}">⇄</button>
                </div>
                <p class="slot-hint" hidden>{{ __('Şəkli önizləmədə sürükləyərək mövqeyini dəyişə bilərsiniz.') }}</p>
                @if($slot->cutout)
                  <button type="button" class="btn btn-ghost fix-bg" hidden>{{ __('Fonu düzəlt') }}</button>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </div>

      <form class="customize-panel" method="POST" action="{{ lroute('cart.add') }}" enctype="multipart/form-data" id="customize-form">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">

        {{-- Said before the first field, not after the money: how long the box
             takes and what jumping the queue costs. --}}
        @include('partials.lead-note')

        @php $photoNo = 0; @endphp
        @foreach($photoSlots as $index => $slot)
          @continue(! $slot->needsUpload())
          @php $photoNo++; @endphp
          <div class="slot-block" data-slot="{{ $index }}">
            <label>{{ $photoNo }}. {{ $slot->label ? __($slot->tr('label')) : __('Şəkil') }}</label>
            {{-- Drawn, not described: what the shot has to look like. --}}
            @include('partials.photo-guide', ['small' => true])
            {{-- Before a photograph: a wide dashed target that is easy to hit.
                 After one: the same label folded into a single line — the
                 picture itself, its name, and the word that says tapping it
                 again puts another one in its place. --}}
            <label class="upload-box" for="photo-input-{{ $index }}">
              <div class="ico">@include('partials.camera-icon')</div>
              <img class="uc-thumb" alt="" hidden>
              <div class="upload-label">{{ __('Şəkil seçmək üçün klikləyin') }}</div>
              <span class="uc-change">{{ __('Dəyiş') }}</span>
            </label>
            <input type="hidden" name="photo_frames[{{ $index }}]" class="photo-frame">
            <input type="file" class="photo-input" id="photo-input-{{ $index }}" name="photos[{{ $index }}]"
                   accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif" required style="display:none;">
            {{-- How the file is getting on: being converted, being made
                 smaller, or not a picture at all. It belongs beside the field
                 he has just tapped — what to DO with the photograph is said
                 under the preview instead, where the photograph is. --}}
            <p class="slot-hint slot-note" hidden></p>
          </div>
        @endforeach

        @php $seenLinks = []; @endphp
        @foreach($textSlots as $index => $slot)
          @if($slot->isAuto())
            {{-- The star map already knows this one — the coordinates of the
                 place, or the date of the night. Asking the customer to copy
                 it out of the page would only invite a typo. --}}
            <input type="hidden" class="text-input" data-auto="{{ $slot->auto }}"
                   name="custom_texts[{{ $index }}]"
                   value="{{ \App\Support\Sky::caption($slot->auto, $skyStart ?? null) }}">
          @elseif($slot->fixed)
            {{-- Part of the design: drawn as set, never asked for, never sent. --}}
            <input type="hidden" class="text-input" data-fixed value="{{ $slot->default_value }}">
          @elseif($slot->link_key && in_array($slot->link_key, $seenLinks, true))
            {{-- A repeat of a field already shown: it follows that field. --}}
            <input type="hidden" class="text-input" data-link="{{ $slot->link_key }}"
                   name="custom_texts[{{ $index }}]"
                   value="{{ old('custom_texts.' . $index, $slot->default_value) }}">
          @else
            @php if ($slot->link_key) $seenLinks[] = $slot->link_key; @endphp
            <div>
              <label for="text-input-{{ $index }}">{{ $slot->label ? __($slot->tr('label')) : __('Mətn') }}</label>
              @if($slot->isTime())
                {{-- Four digits; the colon is put in as the customer types. --}}
                <input type="text" class="text-input time-input" id="text-input-{{ $index }}" name="custom_texts[{{ $index }}]"
                       @if($slot->link_key) data-link="{{ $slot->link_key }}" data-link-lead @endif
                       inputmode="numeric" maxlength="5" pattern="[0-9]{2}:[0-5][0-9]" required
                       placeholder="{{ __('dəq:san (məs. 03:45)') }}" title="{{ __('dəq:san, məs. 03:45') }}"
                       value="{{ old('custom_texts.' . $index, $slot->default_value) }}">
              @elseif($slot->max_lines > 1 || str_contains((string) $slot->default_value, "\n"))
                {{-- Room for more than one line, so Enter breaks the line here too.
                     A text input would quietly drop the line breaks. --}}
                @php $value = old('custom_texts.' . $index, $slot->default_value); @endphp
                <textarea class="text-input" id="text-input-{{ $index }}" name="custom_texts[{{ $index }}]"
                          @if($slot->link_key) data-link="{{ $slot->link_key }}" data-link-lead @endif
                          maxlength="{{ $slot->limit() }}"
                          rows="{{ min(4, max(2, substr_count((string) $value, "\n") + 1)) }}"
                          placeholder="{{ $slot->placeholder ? __($slot->tr('placeholder')) : __('Məs. Ad Soyad və ya qısa mesaj') }}">{{ $value }}</textarea>
                <p class="slot-hint">{{ __('Yeni sətir üçün Enter basın.') }}</p>
              @else
                <input type="text" class="text-input" id="text-input-{{ $index }}" name="custom_texts[{{ $index }}]"
                       @if($slot->link_key) data-link="{{ $slot->link_key }}" data-link-lead @endif
                       maxlength="{{ $slot->limit() }}"
                       placeholder="{{ $slot->placeholder ? __($slot->tr('placeholder')) : __('Məs. Ad Soyad və ya qısa mesaj') }}"
                       value="{{ old('custom_texts.' . $index, $slot->default_value) }}">
              @endif
            </div>
          @endif
        @endforeach

        @if(\App\Support\Sky::wanted($product))
          {{-- The night itself: a date, an hour and a place. The wording that
               goes under the stars is an ordinary caption field of the design,
               so the owner keeps control of how it is set. --}}
          <div class="sky-block" id="sky-block">
            <label>{{ __('Ulduz xəritəsi') }}</label>
            <p class="slot-hint" style="margin-bottom:.6rem;">{{ __('O gecə, o yerin üstündəki səma qutunun üzərinə düşəcək.') }}</p>
            <div class="sky-row">
              <div>
                <label for="star-date" class="sky-lbl">{{ __('Tarix') }}</label>
                <input type="date" id="star-date" name="star_date" class="text-input" required
                       max="{{ now()->addYears(1)->toDateString() }}" min="1900-01-01"
                       value="{{ old('star_date', now()->toDateString()) }}">
              </div>
              <div>
                <label for="star-time" class="sky-lbl">{{ __('Saat') }}</label>
                <input type="time" id="star-time" name="star_time" class="text-input" required
                       data-placeholder="{{ __('Saat seçin') }}"
                       value="{{ old('star_time', '21:00') }}">
              </div>
            </div>
            <div class="sky-row" style="margin-top:.6rem;">
              <div>
                <label for="star-city" class="sky-lbl">{{ __('Yer') }}</label>
                <select id="star-city" class="text-input" data-fancy>
                  @foreach(\App\Support\Sky::places() as $place)
                    <option value="{{ $place['lat'] }},{{ $place['lon'] }}" @selected(old('star_place', 'Bakı') === $place['name'])>{{ $place['name'] }}</option>
                  @endforeach
                  <option value="other">{{ __('Başqa yer — koordinatlarla') }}</option>
                </select>
              </div>
              <div id="sky-own" hidden>
                <label class="sky-lbl">{{ __('Enlik, uzunluq') }}</label>
                <input type="text" id="star-own" class="text-input" inputmode="decimal" placeholder="38.79, 48.48">
              </div>
            </div>
            @if($skyOffers)
              <div class="sky-switches">
                @foreach($skyOffers as $choice)
                  @php $on = $choice === 'time' ? ($skyLook['withTime'] ?? false) : ($skyLook[$choice] ?? false); @endphp
                  <label class="sky-switch">
                    <input type="checkbox" name="{{ \App\Support\Sky::field($choice) }}" value="1"
                           data-sky-switch="{{ $choice }}" @checked(old(\App\Support\Sky::field($choice), $on))>
                    <span>{{ \App\Support\Sky::choiceLabels()[$choice] }}</span>
                  </label>
                @endforeach
              </div>
            @endif
            <input type="hidden" name="star_lat" id="star-lat" value="40.3777">
            <input type="hidden" name="star_lon" id="star-lon" value="49.8920">
            <input type="hidden" name="star_place" id="star-place" value="Bakı">
            <p class="slot-hint" id="sky-coords" style="margin-top:.5rem;"></p>
          </div>
        @endif

        @if($mapSlot)
          {{-- The place itself. What is printed under the streets — the name,
               the coordinates, the date — are ordinary caption fields of the
               design, so the owner keeps control of how they are set. --}}
          <div class="sky-block" id="map-block">
            <label>{{ __('Lokasiya') }}</label>
            <p class="slot-hint" style="margin-bottom:.6rem;">{{ __('Yeri yazın — o yerin küçələri qutunun üzərinə düşəcək.') }}</p>

            {{-- The box he types into is the one that is sent. It used to
                 carry no name at all: the order only knew a place once he
                 had tapped a suggestion from the dropdown, so a customer who
                 typed «Sahil» and pressed the keyboard's done key was refused
                 by two hidden fields he could not see, with a message about a
                 photograph this design does not have. --}}
            <label for="map-search" class="sky-lbl">{{ __('Yer') }}</label>
            <input type="text" id="map-search" name="map_place" class="text-input" autocomplete="off"
                   maxlength="60"
                   placeholder="{{ __('Sahil metrosu, Bakı') }}"
                   value="{{ old('map_place') }}">
            <ul class="map-hits" id="map-hits" hidden></ul>
            <p class="slot-hint" id="map-chosen" style="margin-top:.5rem;"></p>

            @if($mapWantsDate)
              <div class="sky-row" style="margin-top:.6rem;">
                <div>
                  <label for="map-date" class="sky-lbl">{{ __('Tarix') }}</label>
                  <input type="date" id="map-date" name="map_date" class="text-input"
                         max="{{ now()->addYears(1)->toDateString() }}" min="1900-01-01"
                         value="{{ old('map_date') }}">
                </div>
                <div>
                  <label for="map-time" class="sky-lbl">{{ __('Saat') }}</label>
                  <input type="time" id="map-time" name="map_time" class="text-input"
                         data-placeholder="{{ __('Saat seçin') }}" value="{{ old('map_time') }}">
                </div>
              </div>
              <label class="sky-switch" style="margin-top:.4rem;">
                <input type="checkbox" name="map_with_time" value="1" @checked(old('map_with_time'))>
                <span>{{ __('Tarixdə saat da olsun') }}</span>
              </label>
            @endif

            @if(in_array('zoom', $mapOffers, true))
              <div class="range-row" style="margin-top:.7rem;">
                <span class="lbl">{{ __('Yaxınlıq') }}</span>
                <input type="range" id="map-zoom" name="map_zoom" min="{{ \App\Support\StreetMap::ZOOM_MIN }}"
                       max="{{ \App\Support\StreetMap::ZOOM_MAX }}"
                       value="{{ old('map_zoom', $mapLook['zoom']) }}">
              </div>
            @else
              <input type="hidden" name="map_zoom" id="map-zoom" value="{{ old('map_zoom', $mapLook['zoom']) }}">
            @endif
            <p class="map-frame-hint">{{ __('Xəritəni qutunun üzərində sürüşdürün — pəncərədə qalan çap olunacaq.') }}</p>

            @if(in_array('marker', $mapOffers, true))
              <p class="sky-lbl" style="margin-top:.7rem;">{{ \App\Support\StreetMap::choiceLabels()['marker'] }}</p>
              <div class="map-marks">
                @foreach(\App\Support\StreetMap::MARKS as $mark)
                  <label class="map-mark">
                    <input type="radio" name="map_marker" value="{{ $mark }}" data-map-mark
                           @checked(old('map_marker', $mapLook['marker'] ?? 'heart') === $mark)>
                    @include('partials.map-mark', ['mark' => $mark])
                  </label>
                @endforeach
              </div>
            @endif

            @if(in_array('pin', $mapOffers, true))
              <div class="sky-switches">
                <label class="sky-switch">
                  <input type="checkbox" name="map_pin" value="1" data-map-switch="pin"
                         @checked(old('map_pin', $mapLook['pin']))>
                  <span>{{ \App\Support\StreetMap::choiceLabels()['pin'] }}</span>
                </label>
              </div>
            @endif

            {{-- Filled when he taps a suggestion or drags the map; left empty
                 when he simply typed the name, and the shop then looks it up
                 itself. --}}
            <input type="hidden" name="map_lat" id="map-lat" value="{{ old('map_lat') }}">
            <input type="hidden" name="map_lon" id="map-lon" value="{{ old('map_lon') }}">
            <p class="slot-hint" style="margin-top:.6rem;">{{ \App\Support\StreetMap::creditLong() }}</p>
          </div>
        @endif

        @if($product->spotify_code)
          {{-- A song on the box. The customer pastes the link Spotify gave him
               and sees, right here, the code that will be printed — so a wrong
               link is caught by him, not by us at the press. Optional: a box
               without a song is still a box. --}}
          <div class="spotify-pick">
            <label for="spotify-uri">{{ __('Spotify mahnısı') }}
              <span class="opt">{{ __('istəyə bağlı') }}</span></label>
            <input type="text" id="spotify-uri" name="spotify_uri" inputmode="url" autocomplete="off"
                   spellcheck="false" placeholder="https://open.spotify.com/track/…"
                   value="{{ old('spotify_uri') }}">
            <p class="slot-hint" id="spotify-hint">{{ __('Spotify-da mahnını açın → Paylaş → Linki kopyala, sonra bura yapışdırın.') }}</p>
            <div class="spotify-shown" id="spotify-shown" hidden>
              <div class="sp-top">
                <svg class="sp-mark" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1DB954"/><path fill="#fff" d="M17.2 10.9a.94.94 0 0 1-1.29.31c-2.5-1.53-5.65-1.87-9.36-1.03a.94.94 0 1 1-.42-1.83c4.06-.93 7.55-.53 10.36 1.19.44.27.58.85.31 1.36Zm-1.4 2.85a.78.78 0 0 1-1.08.26c-2.14-1.32-5.4-1.7-7.93-.93a.78.78 0 1 1-.45-1.5c2.89-.88 6.48-.45 8.94 1.06.37.23.49.71.26 1.11Zm-1.25 2.75a.63.63 0 0 1-.86.21c-1.87-1.14-4.22-1.4-6.99-.77a.63.63 0 1 1-.28-1.22c3.03-.69 5.63-.39 7.73.89.3.18.39.57.21.86Z"/></svg>
                <b id="spotify-kind">{{ __('Mahnı') }}</b>
                <span class="sp-ok">{{ __('hazırdır') }}</span>
                <a id="spotify-open" class="sp-open" target="_blank" rel="noopener">{{ __('dinlə ↗') }}</a>
              </div>
              <div class="sp-tile">
                <img id="spotify-code-img" alt="{{ __('Spotify kodu') }}" width="320" height="80">
              </div>
              <span class="sp-note">{{ __('Bu kod qutunun üstündə çap olunacaq — telefonun kamerası ilə oxunur.') }}</span>
            </div>
          </div>
        @endif

        @if($bundle)
          {{-- A ready package. What is in it was settled by the shop, so the
               page says so plainly instead of offering the choices again. The
               hidden fields below are a convenience: the basket reads the
               package itself and writes over whatever is posted. --}}
          <input type="hidden" name="bundle_id" value="{{ $bundle->id }}">
          <input type="hidden" name="chocolate_id" value="{{ $bundle->chocolate_id }}">
          <input type="hidden" name="wrapping_id" value="{{ $bundle->wrapping_id }}">
          <div class="bundle-card">
            <div class="bundle-head">
              <span class="bundle-tag">{{ __('Hazır paket') }}</span>
              <b>{{ $bundle->label() }}</b>
            </div>
            <ul class="bundle-has">
              <li>🎁 {{ $product->name }}</li>
              @if($bundle->chocolate)<li>🍫 {{ $bundle->chocolate->name }}</li>@endif
              @if($bundle->wrapping)<li>🎀 {{ $bundle->wrapping->name }}</li>@endif
              @if($bundle->letter_on)<li>💌 {{ \App\Support\Letter::text('box_label') }}</li>@endif
              @if($bundle->ar_on)<li>🎬 {{ __('Canlı şəkil (AR)') }}</li>@endif
            </ul>
            <p class="slot-hint">{{ __('Paketin tərkibi dəyişmir — qiymət bütün dəstə görədir. Şəklinizi və sözlərinizi əlavə edin, bu qədər.') }}</p>
          </div>
        @endif

        @if($chocolates->isNotEmpty() && ! $bundle && $product->needsChocolate())
          {{-- The bar that goes inside the box. A xonça box holds none. --}}
          {{-- One brand at a time, so the list stays short however many bars there are. The owner's
               top brands come first and glow orange; the rest follow A–Z, the unbranded last. --}}
          @php
            $top = array_values(array_intersect(\App\Models\Setting::topBrands(), $chocolates->pluck('brand')->unique()->all()));
            $brands = $chocolates->groupBy('brand')->sortBy(function ($bars, $brand) use ($top) {
                $rank = array_search($brand, $top, true);

                return $rank !== false ? sprintf('0%03d', $rank)
                    : ($brand === \App\Support\ChocolateBrand::OTHER ? '2' : '1') . mb_strtolower($brand);
            });
            /* One bar is chosen already, and the customer changes it only if
               he wants to. He was being asked which of a hundred and sixty
               bars goes inside before the basket would take the box — the
               one decision in the whole order he has no opinion about, and
               the one that stopped him. The cheapest bar in the shop,
               whatever brand it belongs to — the page's own «…-dan» price is
               worked out from exactly that bar, so the figure he was shown
               in the catalogue is the figure he now sees in the total. */
            $picked = $chocolates->firstWhere('id', (int) old('chocolate_id'));
            $picked ??= $chocolates->sortBy('price')->first();
            $openBrand = $picked['brand'] ?? $brands->keys()->first();
          @endphp
          <div class="choc-block" id="choc-block">
            <label>{{ __('Qutunun içindəki şokolad') }}</label>
            {{-- Said out loud, because a pre-ticked radio deep in a list is
                 easy to miss: he is told one is already in the box and that
                 he may change it, rather than being made to choose. --}}
            <p class="slot-hint" style="margin-bottom:.6rem;">{{ __('Bir şokolad artıq seçilib — istəsəniz dəyişin.') }}</p>
            @if($brands->count() > 1)
              @php
                /* Thirty brands held half the page and the chocolate itself
                   was below the fold. The ones the owner marked, the one that
                   is open and the one already chosen are always on screen;
                   the rest wait behind the button under them. */
                $alwaysOn = 8;
                $folded = [];
                $seen = 0;
                foreach ($brands as $brand => $bars) {
                    $must = in_array($brand, $top, true)
                        || $brand === $openBrand
                        || ($picked && $picked['brand'] === $brand);
                    if ($must || $seen < $alwaysOn) {
                        $seen++;
                        continue;
                    }
                    $folded[] = $brand;
                }
              @endphp
              <div class="choc-brands @if($folded) is-folded @endif" aria-label="{{ __('Marka seçin') }}">
                @foreach($brands as $brand => $bars)
                  <button type="button" class="choc-brand{{ in_array($brand, $top, true) ? ' top' : '' }}{{ $brand === $openBrand ? ' active' : '' }}{{ $picked && $picked['brand'] === $brand ? ' has-pick' : '' }}{{ in_array($brand, $folded, true) ? ' is-more' : '' }}"
                          data-brand="{{ $brand }}" aria-pressed="{{ $brand === $openBrand ? 'true' : 'false' }}">{{ $brand === \App\Support\ChocolateBrand::OTHER ? __($brand) : $brand }} <span>{{ $bars->count() }}</span></button>
                @endforeach
              </div>
              @if($folded)
                <button type="button" class="brand-more" id="brand-more" aria-expanded="false">
                  <span class="l">{{ __('Bütün markalar') }} <b>{{ count($folded) }}</b></span>
                  <span class="m">{{ __('Yığ') }}</span>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
              @endif
            @endif
            <div role="radiogroup" aria-label="{{ __('Şokolad seçin') }}">
              @foreach($brands as $brand => $bars)
                {{-- A brand with many bars fills a phone screen on its own, so only the
                     first few show and the rest wait behind one button. The group opens
                     by itself when the bar already chosen is further down the list. --}}
                @php
                  $pickedHere = $picked && $picked['brand'] === $brand
                      ? $bars->values()->search(fn ($b) => $b['id'] === $picked['id'])
                      : false;
                @endphp
                <div class="choc-group{{ $pickedHere !== false && $pickedHere >= 6 ? ' open' : '' }}" data-brand="{{ $brand }}" @if($brand !== $openBrand) hidden @endif>
                  <div class="choc-grid">
                    @foreach($bars as $choc)
                      <label class="choc-card">
                        <input type="radio" name="chocolate_id" value="{{ $choc['id'] }}" data-price="{{ $choc['price'] }}" data-name="{{ $choc['name'] }}" data-brand="{{ $brand }}"
                               @checked($picked && $picked['id'] === $choc['id'])>
                        <span class="choc-pic">
                          @if($choc['image'])<img src="{{ $choc['image'] }}" alt="" loading="lazy">@else🍫@endif
                        </span>
                        <span class="choc-name">{{ $choc['name'] }}</span>
                        <span class="choc-meta">{{ $choc['weight'] }}<b>+{{ \App\Support\Price::format($choc['price']) }}</b></span>
                      </label>
                    @endforeach
                  </div>
                  @if($bars->count() > 6)
                    <button type="button" class="choc-more">
                      <span class="m">{{ __('Hamısını göstər') }} <b>{{ $bars->count() }}</b></span>
                      <span class="l">{{ __('Yığ') }}</span>
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                  @endif
                </div>
              @endforeach
            </div>
            <p class="choc-error" id="choc-error" role="alert" @unless($errors->has('chocolate_id')) hidden @endunless>{{ $errors->first('chocolate_id') ?: __('Qutunun içinə şokolad seçin.') }}</p>
          </div>
        @endif

        @if($wrappings->isNotEmpty() && ! $bundle && ! $mini)
          {{-- Gift wrap: swatches of paper, grouped by price. Picking one shows the box wrapped in it. --}}
          <div class="wrap-block" id="wrap-block">
            <label>{{ __('Hədiyyə qablaşdırması') }}</label>
            {{-- One row, not two: it says what is chosen and opens the papers. --}}
            <details class="wrap-open" @if(old('wrapping_id')) open @endif>
              <summary>
                {{-- The row says what is chosen, open or closed. --}}
                <span id="wrap-chosen">{{ __('Qablaşdırmasız') }}</span>
                {{-- Nothing chosen costs nothing: the row says so by staying empty. --}}
                <b id="wrap-chosen-price"></b>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
              </summary>
              <label class="wrap-none">
                <input type="radio" name="wrapping_id" value="" data-price="0" data-name="" @checked(! old('wrapping_id'))>
                <span>{{ __('Qablaşdırmasız') }}</span><b></b>
              </label>
            @foreach($wrappings->groupBy(fn ($w) => number_format($w['price'], 2, '.', '')) as $price => $group)
              <div class="wrap-group">
                <div class="wrap-price">+{{ \App\Support\Price::format((float) $price) }}</div>
                <div class="wrap-swatches">
                  @foreach($group as $w)
                    <label class="wrap-swatch" title="{{ $w['name'] }}">
                      <input type="radio" name="wrapping_id" value="{{ $w['id'] }}" data-price="{{ $w['price'] }}" data-name="{{ $w['name'] }}"
                             data-pattern="{{ $w['pattern'] }}" data-ribbon="{{ $w['ribbon'] }}" data-color="{{ $w['color'] }}" data-scale="{{ $w['scale'] }}"
                             @checked((string) old('wrapping_id') === (string) $w['id'])>
                      <span class="sw" style="background-image:url('{{ $w['swatch'] ?? $w['pattern'] }}')">
                        @if($w['ribbon'] !== 'none')<i style="--rb: {{ $w['color'] }}"></i>@endif
                      </span>
                      @if($w['new'])<span class="ni-badge wrap-new">{{ __('Yeni') }}</span>@endif
                      <span class="nm">{{ $w['name'] }}</span>
                    </label>
                  @endforeach
                </div>
              </div>
            @endforeach
            </details>
            {{-- The box as it will be handed over, in the paper just picked. --}}
            <div class="wrap-preview" id="wrap-preview" data-gift-open title="{{ __('Hər tərəfdən bax') }}" hidden>
              @include('partials.gift-box', ['wrap' => null])
              <p class="wrap-preview-name" id="wrap-preview-name"></p>
              @include('partials.preview-mark')
            </div>
          </div>
        @endif

        @if(\App\Support\Letter::enabled() && (! $bundle || $bundle->letter_on) && ! $mini)
          {{-- A Polaroid letter inside the box: a photo, a few words, or both.
               Inside a package it is not a choice: it is in, and its fields
               are open from the start, because the words are still his. --}}
          @php $letterOn = $bundle ? true : (bool) old('letter_on'); @endphp
          <div class="letter-block" id="letter-block">
            @if($bundle)
              <input type="hidden" name="letter_on" value="1">
              <div class="letter-toggle is-set">
                <span>💌 {{ \App\Support\Letter::text('box_label') }}</span>
                <b>{{ __('paketdə') }}</b>
              </div>
            @else
            <label class="letter-toggle">
              <input type="checkbox" name="letter_on" value="1" id="letter-on" @checked($letterOn)>
              <span>💌 {{ \App\Support\Letter::text('box_label') }}</span>
              <b>+{{ \App\Support\Price::format(\App\Support\Letter::price()) }}</b>
            </label>
            @endif
            <div class="letter-fields" id="letter-fields" @unless($letterOn) hidden @endunless>
              <div class="letter-mini">@include('partials.polaroid', ['id' => 'letter-preview', 'text' => old('letter_text')])</div>
              <div class="letter-inputs">
                <label class="letter-file">
                  <input type="file" name="letter_photo" id="letter-photo" accept="image/*">
                  <span id="letter-photo-name">📷 {{ __('Şəkil (istəyə görə)') }}</span>
                </label>
                <textarea name="letter_text" id="letter-text" rows="3" maxlength="{{ \App\Support\Letter::maxLength() }}"
                          placeholder="{{ __('Məktubun mətni (istəyə görə)') }}">{{ old('letter_text') }}</textarea>
                <p class="slot-hint">{{ __('Şəkil olmasa, mətn polaroidin içində yazılır.') }}</p>
              </div>
            </div>
          </div>
        @endif

        @if(\App\Support\LiveMaterials::enabled() && (! $bundle || $bundle->ar_on) && ! $mini)
          {{-- A live photo: the customer's video plays over the box when a phone's camera sees it.
               The box's own design becomes the picture the camera looks for, made ready on sending. --}}
          @php $arOn = $bundle ? true : (bool) old('ar_on'); @endphp
          <div class="letter-block" id="ar-block">
            @if($bundle)
              <input type="hidden" name="ar_on" value="1">
              <div class="letter-toggle is-set">
                <span>🎬 {{ __('Canlı şəkil (AR), qutu telefonda canlanır') }}</span>
                <b>{{ __('paketdə') }}</b>
              </div>
            @else
            <label class="letter-toggle">
              <input type="checkbox" name="ar_on" value="1" id="ar-on" @checked($arOn)>
              <span>🎬 {{ __('Canlı şəkil (AR), qutu telefonda canlanır') }}</span>
              <b>+{{ \App\Support\Price::format(\App\Support\LiveMaterials::price()) }}</b>
            </label>
            @endif
            <div id="ar-fields" @unless($arOn) hidden @endunless style="margin-top:.8rem;">
              <p class="slot-hint" style="margin:0 0 .6rem;">{{ __('Qutuya QR kod çap edirik. Hədiyyəni alan QR kodu oxudub telefonu qutunun şəklinə tutanda, sizin videonuz şəklin üstündə oynayır, tətbiq yükləmədən.') }}</p>
              <label class="letter-file">
                <input type="file" name="ar_video" id="ar-video" accept="video/mp4,video/quicktime,video/webm,video/*">
                <span id="ar-video-name">🎬 {{ __('Video seçin (MP4/MOV, :mb MB-a qədər)', ['mb' => \App\Support\LiveMaterials::videoMb()]) }}</span>
              </label>
              <p class="slot-hint">{{ __('Ən yaxşısı 10–30 saniyəlik, şaquli çəkilmiş video. Qutunun dizaynı kamera üçün özü hazırlanır, "Səbətə at" basanda bir neçə saniyə çəkir.') }}</p>
              <input type="file" name="ar_photo" id="ar-photo" hidden>
              <input type="file" name="ar_mind" id="ar-mind" hidden>
            </div>
          </div>
        @endif

        <div class="qty-row">
          <div>
            <label for="quantity">{{ __('Say') }}</label>
            @php
              $least = \App\Support\Cart::least($product);
              $most = \App\Support\Cart::most(null, $product);
            @endphp
            <input type="number" id="quantity" name="quantity" value="{{ old('quantity', $least) }}"
                   min="{{ $least }}" max="{{ $most }}">
            {{-- A xonça is not sold by the box, and the page says so before
                 the customer types a number the basket will refuse. --}}
            @if($least > 1)
              <p class="slot-hint" style="margin:.4rem 0 0;">{{ __('Ən az :least ədəd.', ['least' => $least]) }}</p>
            @endif
          </div>
          @if(\App\Support\DeliveryTime::rushFee() > 0)
            {{-- Made before the others: chosen here, paid once for the order. --}}
            <label class="rush-pick" for="rush">
              <input type="checkbox" name="rush" id="rush" value="1" @checked(old('rush', \App\Support\Cart::rush()))>
              <span class="rush-box" aria-hidden="true">⚡</span>
              <span class="rush-text">
                <b>{{ __('Təcili hazırlansın') }}</b>
                <small>{{ __('Bir neçə saat ərzində hazır olur, növbədənkənar.') }}</small>
              </span>
              <span class="rush-fee">+{{ \App\Support\Price::format(\App\Support\DeliveryTime::rushFee()) }}</span>
            </label>
          @endif
        </div>

        @if($product->price || $chocolates->isNotEmpty() || $wrappings->isNotEmpty() || \App\Support\Letter::enabled())
          <div class="price-sum" id="price-sum" data-box="{{ (float) $product->price }}"
               data-bundle="{{ $bundle ? (float) $bundle->price : 0 }}">
            @if($bundle)
              <div>
                <span class="sum-name">{{ $bundle->label() }}</span>
                <span>
                  @if($bundle->fullPrice())<s>{{ \App\Support\Price::format($bundle->fullPrice()) }}</s> @endif
                  <b>{{ \App\Support\Price::format($bundle->price) }}</b>
                </span>
              </div>
            @else
            <div><span>{{ __('Qutu') }}</span><span>{{ $product->price ? \App\Support\Price::format($product->price) : __('sorğu ilə') }}</span></div>
            @endif
            @if($chocolates->isNotEmpty() && ! $bundle && $product->needsChocolate())
              <div><span id="sum-choc-name" class="sum-name">{{ __('Şokolad') }}</span><span id="sum-choc">{{ __('seçilməyib') }}</span></div>
            @endif
            @if(\App\Support\LiveMaterials::enabled() && ! $bundle && ! $mini)
              <div id="sum-ar-row" data-price="{{ \App\Support\LiveMaterials::price() }}" hidden><span>{{ __('Canlı şəkil (AR)') }}</span><span>{{ \App\Support\Price::format(\App\Support\LiveMaterials::price()) }}</span></div>
            @endif
            @if(\App\Support\Letter::enabled() && ! $bundle && ! $mini)
              <div id="sum-letter-row" data-price="{{ \App\Support\Letter::price() }}" hidden><span>{{ __('Polaroid məktub') }}</span><span id="sum-letter">{{ \App\Support\Price::format(\App\Support\Letter::price()) }}</span></div>
            @endif
            @if($wrappings->isNotEmpty() && ! $bundle && ! $mini)
              <div id="sum-wrap-row" hidden><span id="sum-wrap-name" class="sum-name">{{ __('Qablaşdırma') }}</span><span id="sum-wrap">—</span></div>
            @endif
            @if(\App\Support\DeliveryTime::rushFee() > 0)
              <div id="sum-rush-row" data-price="{{ \App\Support\DeliveryTime::rushFee() }}" hidden><span>{{ __('Təcili hazırlansın') }}</span><span>{{ \App\Support\Price::format(\App\Support\DeliveryTime::rushFee()) }}</span></div>
            @endif
            <div class="total"><span>{{ __('Cəmi') }}</span><span id="sum-total">—</span></div>
          </div>
        @endif

        {{-- A twin of the button, pinned to the bottom of a phone screen.
             The page is seven and a half screens tall and the real button
             sits on the fourth: a customer who had chosen everything still
             had to guess that scrolling further would find a way to buy. It
             shows itself once he has scrolled past the preview and hides
             again when the real button is on screen, so he never sees two. --}}
        <div class="buy-bar" id="buy-bar" hidden>
          <span class="buy-bar-sum"><b id="buy-bar-total">—</b></span>
          <button type="submit" class="btn btn-primary btn-flame" id="buy-bar-btn"
                  @if($needsPhoto || $noPrice) disabled @endif>{{ __('Səbətə Əlavə Et') }}</button>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-flame" id="add-to-cart-btn"
                @if($needsPhoto || $noPrice) disabled @endif>{{ __('Səbətə Əlavə Et') }}</button>
        {{-- The button is shut until the picture is there; say so, or it looks
             broken. On a design that needs no photo the line is still here,
             empty, because anything else the form refuses is said in it too. --}}
        <p class="add-hint" id="add-hint" @unless($needsPhoto || $noPrice) hidden @endunless>{{ $noPrice
            ? __('Bu dizaynın qiyməti hələ təyin olunmayıb — bizə yazın, sizin üçün hesablayaq.')
            : ($needsPhoto ? __('Əvvəlcə şəklinizi yükləyin — sonra düymə işə düşür.') : '') }}</p>
      </form>
    </div>
  </div>
</section>

@if($gifts->isNotEmpty())
  {{-- The occasions this design suits, said the way a caption says them —
       not offered as a way out. The owner asked for hashtags: words, not
       buttons. They used to be links, which made the row look like six
       decisions a visitor had to take before he could get on with the one
       he had already made. The same occasions are still linked from the
       front page, the footer and the gift hub, so nothing is lost to a
       search engine by letting them rest here. --}}
  <section>
    <div class="wrap">
      <div class="section-head center">
        <h2>{{ __('Bu dizayn hansı münasibətlərə uyğundur') }}</h2>
      </div>
      <p class="occ-tags">
        @foreach($gifts as $gift)
          <span class="occ-tag">#{{ $gift->linkText() }}</span>
        @endforeach
      </p>
    </div>
  </section>
@endif

{{-- What people who bought this very design said about it. --}}
@if($standing['count'] > 0)
  <section>
    <div class="wrap-narrow">
      <div class="section-head">
        <span class="eyebrow">{{ __('Rəylər') }}</span>
        <h2>{{ __('Bu dizaynı alanlar nə deyir') }}</h2>
        <p class="rv-line">
          @include('partials.stars', ['of' => $standing['average']])
          <b>{{ number_format($standing['average'], 1) }}</b>
          <span>{{ trans_choice('{1} :count rəy|[2,*] :count rəy', $standing['count'], ['count' => $standing['count']]) }}</span>
        </p>
      </div>
      <div class="rv-list">
        @foreach($reviews as $review)
          @include('reviews.one', ['review' => $review])
        @endforeach
      </div>
      @if($standing['count'] > $reviews->count())
        <div class="section-foot">
          <a href="{{ lroute('reviews.index') }}" class="btn btn-ghost">{{ __('Bütün rəylər') }}</a>
        </div>
      @endif
    </div>
  </section>
@endif

@if($related->isNotEmpty())
  <section class="tinted">
    <div class="wrap">
      <div class="section-head center">
        <span class="eyebrow" style="justify-content:center;">{{ __('Oxşar dizaynlar') }}</span>
        <h2>{{ __('Bunlara da baxın') }}</h2>
      </div>
      <div class="cards-grid">
        {{-- a name of its own: the page's own $product is still needed below --}}
        @foreach($related as $other)
          @include('partials.p-card', ['product' => $other])
        @endforeach
      </div>
    </div>
  </section>
@endif
{{-- Who owns the artwork: at the foot of the page, where a notice of this
     kind belongs. It used to sit between the box and the upload box, so the
     first thing a customer met on his way to ordering was a warning about
     copying designs. --}}
<section class="design-rights-foot">
  <div class="wrap-narrow">
    @include('partials.design-rights')
  </div>
</section>

@if($cutsFaces)
  @include('partials.cutout-brush')
@endif
@endsection

@section('page_script')
@if($findsFaces)
<script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
@endif
{{-- Before anything that opens a customer's photograph: it decodes straight
     to the size wanted, so a phone picture never becomes a bitmap the tab
     cannot carry. --}}
<script src="{{ asset('js/photo-shrink.js') }}?v={{ \App\Support\Assets::version('js/photo-shrink.js') }}"></script>
@if(\App\Support\Sky::wanted($product))
  <script src="{{ asset('js/star-data.js') }}?v={{ \App\Support\Assets::version('js/star-data.js') }}"></script>
  @if($skyExtras)
    <script src="{{ asset('js/star-extra.js') }}?v={{ \App\Support\Assets::version('js/star-extra.js') }}"></script>
  @endif
  <script src="{{ asset('js/star-map.js') }}?v={{ \App\Support\Assets::version('js/star-map.js') }}"></script>
@endif
@if($mapSlot)
  <script src="{{ asset('js/street-map.js') }}?v={{ \App\Support\Assets::version('js/street-map.js') }}"></script>
@endif
@if($cutsFaces)
<script defer src="{{ asset('js/face-cutout.js') }}?v={{ \App\Support\Assets::version('js/face-cutout.js') }}"></script>
<script defer src="{{ asset('js/cutout-brush.js') }}?v={{ \App\Support\Assets::version('js/cutout-brush.js') }}"></script>
@endif
<script src="{{ asset('js/box-render.js') }}?v={{ \App\Support\Assets::version('js/box-render.js') }}"></script>
<script src="{{ asset('js/scene-render.js') }}?v={{ \App\Support\Assets::version('js/scene-render.js') }}"></script>
<script src="{{ asset('js/wrap-render.js') }}?v={{ \App\Support\Assets::version('js/wrap-render.js') }}"></script>
<script src="{{ asset('js/gift-box.js') }}?v={{ \App\Support\Assets::version('js/gift-box.js') }}"></script>
<script src="{{ asset('js/polaroid.js') }}?v={{ \App\Support\Assets::version('js/polaroid.js') }}"></script>
@if(\App\Support\LiveMaterials::enabled())
<script src="{{ asset('js/live-target.js') }}?v={{ \App\Support\Assets::version('js/live-target.js') }}"></script>
@endif
<script>
(function(){
  "use strict";

  var ANGLES = @json($viewData);
  var SLOT_COUNT = {{ $photoSlots->count() }};
  var SKY_SLOT = @json($photoSlots->values()->map(fn ($s) => $s->isSky())->all());
  var MAP_SLOT = @json($photoSlots->values()->map(fn ($s) => $s->isMap())->all());

  /* What the customer said about the place. `lat` stays null until he picks
     one, and the window draws its own quiet stand-in until then. */
  @php
    $spotStart = $mapSlot
        ? ['lat' => null, 'lon' => null, 'place' => '', 'date' => null, 'time' => '', 'withTime' => false]
          + $mapLook
        : null;
  @endphp
  var spot = @json($spotStart);

  /* What the customer said about the night, and the little that follows from
     it. Read by the drawing below; changed by the controls further down. */
  @php
    $skyStart = \App\Support\Sky::wanted($product)
        ? ['date' => now()->toDateString(), 'time' => '21:00', 'lat' => 40.3777, 'lon' => 49.8920, 'tz' => 4]
        : null;
  @endphp
  var sky = @json($skyStart);
  if (sky) {
    /* How it looks before he touches a switch — what the owner set. */
    Object.assign(sky, @json($skyLook ?? []));
  }

  /* The switches under the date, straight into the drawing. */
  document.querySelectorAll('[data-sky-switch]').forEach(function(el){
    el.addEventListener('change', function(){
      var key = el.dataset.skySwitch === 'time' ? 'withTime' : el.dataset.skySwitch;
      sky[key] = el.checked;
      document.querySelectorAll('[data-auto]').forEach(function(f){ f.value = autoCaption(f.dataset.auto); });
      draw();
    });
  });

  var FACE_MODEL_URL = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights';
  var faceModelReady = null;
  function ensureFaceModel(){
    if (!faceModelReady) {
      faceModelReady = (typeof faceapi === 'undefined')
        ? Promise.reject(new Error('face-api not loaded'))
        : faceapi.nets.tinyFaceDetector.loadFromUri(FACE_MODEL_URL);
    }
    return faceModelReady;
  }
  /**
   * The face models are heavy — measured 3.4 MB on a first visit, most of it
   * the cutter's WebAssembly — and they used to be fetched half a second after
   * the page opened, whether or not anybody ever uploaded anything. On a phone
   * that is a few megabytes of somebody's data spent on looking at a picture,
   * and the page feels stuck while it happens.
   *
   * So nothing is fetched until the customer reaches for a photograph. The
   * upload control's own click starts it: the system's file picker then stands
   * open for several seconds, and the download happens inside that time, which
   * was being wasted anyway. Touching the window's controls counts too, for a
   * customer who starts by looking at the zoom slider.
   */
  var warmed = false;
  function warmFaceTools(){
    if (warmed) return;
    warmed = true;
    if (typeof faceapi !== 'undefined' || document.querySelector('script[src*="face-api"]')) {
      ensureFaceModel().catch(function(){});
    }
    if (window.NefisCutout) window.NefisCutout.warm();
  }
  Array.prototype.forEach.call(
    document.querySelectorAll('input[type="file"][name^="photos"]'),
    function (input) { input.addEventListener('click', warmFaceTools); }
  );
  Array.prototype.forEach.call(
    document.querySelectorAll('.slot-block'),
    function (block) { block.addEventListener('pointerdown', warmFaceTools, { once: true }); }
  );

  /* The song on the box. Whatever Spotify handed the customer — the share
     link, the app's own uri, a country prefix, a ?si= tail — comes down to
     one address, and the code is drawn from it on the spot. Seeing the bars
     appear is what tells him the link was the right one; the server checks
     the same thing again when the box goes into the basket. */
  var songInput = document.getElementById('spotify-uri');
  if (songInput) {
    var songHint = document.getElementById('spotify-hint');
    var songShown = document.getElementById('spotify-shown');
    var songImg = document.getElementById('spotify-code-img');
    var songKind = document.getElementById('spotify-kind');
    var songOpen = document.getElementById('spotify-open');
    var ASKED = songHint.textContent;
    var KINDS = 'track|album|playlist|artist|episode|show';
    /* The same words the order will use, so he reads one name throughout. */
    var KIND_NAMES = { track: @json(__('Mahnı')), album: @json(__('Albom')), playlist: @json(__('Pleylist')),
      artist: @json(__('İfaçı')), episode: @json(__('Epizod')), show: @json(__('Podkast')) };

    function songUri(v){
      v = (v || '').trim();
      var m = v.match(new RegExp('^spotify:(' + KINDS + '):([A-Za-z0-9]{22})$'));
      if (m) return 'spotify:' + m[1] + ':' + m[2];
      m = v.match(new RegExp('^https?://(?:open|play)\\.spotify\\.com/(?:intl-[a-z-]+/)?(' + KINDS + ')/([A-Za-z0-9]{22})'));
      return m ? 'spotify:' + m[1] + ':' + m[2] : null;
    }

    function showSong(){
      var raw = songInput.value.trim();
      var uri = songUri(raw);
      songHint.classList.toggle('bad', raw !== '' && !uri);
      songHint.textContent = uri || raw === '' ? ASKED
        : @json(__('Bu, Spotify linkinə oxşamır. Spotify-da mahnını açın → Paylaş → Linki kopyala.'));
      songShown.hidden = !uri;
      if (uri) {
        songImg.src = 'https://scannables.scdn.co/uri/plain/png/ffffff/black/640/' + uri;
        var kind = uri.split(':')[1];
        songKind.textContent = KIND_NAMES[kind] || KIND_NAMES.track;
        songOpen.href = 'https://open.spotify.com/' + kind + '/' + uri.split(':')[2];
      }
    }

    songInput.addEventListener('input', showSong);
    /* A paste lands before the value is read, so wait a tick for it. */
    songInput.addEventListener('paste', function(){ setTimeout(showSong, 0); });
    showSong();
  }

  /* How big a photograph the preview keeps in memory. The box is printed
     from the file the customer sends, not from this, so a long side of
     1600 is far more than the screen can show and far less than a phone
     chokes on. NefisPhoto decodes straight to this size. */
  var PREVIEW_MAX = 1600;
  var PHOTO_MAX_BYTES = @json(\App\Http\Controllers\CartController::PHOTO_MAX_KB * 1024);

  var canvas = document.getElementById('preview-canvas');
  var ctx = canvas.getContext('2d');

  /* How many pixels the preview actually paints.
     The canvas used to be the design's own print size — 1600 x 2000 on some
     of them — and every letter typed repainted all 3.2 million of those.
     A telephone holds that surface in about 13 MB and redraws it on every
     keystroke, which is what made this page stop answering on Android.
     The box is printed from the files the customer sends and never from
     this canvas, so the preview only needs the pixels a screen can show.
     Everything below still draws in the design's own coordinates; the
     transform set in draw() is the single place they become pixels. */
  var PREVIEW_CAP = window.innerWidth < 700 ? 900 : 1400;
  var drawScale = 1, logicalW = 0, logicalH = 0;
  var stageBox = canvas.parentNode;

  function sizeCanvas(w, h){
    logicalW = w;
    logicalH = h;
    drawScale = Math.min(1, PREVIEW_CAP / Math.max(w, h));
    canvas.width = Math.max(1, Math.round(w * drawScale));
    canvas.height = Math.max(1, Math.round(h * drawScale));
    /* The frame takes the shape of the view inside it.
       It used to be set once, from the first scene, and never again — so the
       flat view of a box (969 x 1895) was being shown in a frame cut for a
       mockup (1600 x 2000). The canvas is sized in both directions by the
       stylesheet, and Safari, given a frame of one shape and a picture of
       another, fills the frame: on an iPhone the design came out half again
       too wide, and the faces on it with it. Chrome letterboxed instead, so
       nothing looked wrong here. Matching the frame to the view leaves
       neither browser anything to decide. */
    if (stageBox) stageBox.style.aspectRatio = w + ' / ' + h;
    /* A very tall view (a mini box is nearly twice as tall as wide) would
       fill the whole screen at the column's width: keep it to about one
       screen's height, centred. */
    if (stageBox) {
      var tall = h / w > 1.5;
      stageBox.style.maxWidth = tall ? 'calc(min(' + (window.innerWidth < 700 ? '58vh' : '70vh') + ', 38rem) * ' + w + ' / ' + h + ')' : '';
      stageBox.style.marginInline = tall ? 'auto' : '';
    }
  }
  var addBtn = document.getElementById('add-to-cart-btn');
  var addHint = document.getElementById('add-hint');
  /* A shut button with nothing said about it reads as a broken one, so the
     line under it always tells the customer what is still missing. */
  function markAdd(bad){
    if (!addHint) return;
    addHint.hidden = ! (bad || addBtn.disabled);
    addHint.classList.toggle('bad', ! ! bad);
    /* Three things can be missing, and saying the wrong one is worse than
       saying nothing: a map design has no photograph to upload, and the
       line used to send its customer hunting for a field that is not on
       the page. */
    addHint.textContent = cutting
      ? @json(__('Şəkil hazırlanır, bir neçə saniyə…'))
      : (placeMissing()
        ? @json(__('Yeri yazın — sonra düymə işə düşür.'))
        : @json(__('Əvvəlcə şəklinizi yükləyin — sonra düymə işə düşür.')));
  }
  /* Cutting the face out takes seconds on the first photo. The button
     stays shut while it runs: otherwise a customer who taps straight
     after choosing would order the uncut photo — background, room and
     all — onto a design that is a drawn body with a hole for a head. */
  var cutting = 0;
  var anglePrev = document.getElementById('angle-prev');
  var angleNext = document.getElementById('angle-next');
  var angleThumbs = document.querySelectorAll('.angle-thumb');
  var slotBlocks = Array.prototype.slice.call(document.querySelectorAll('.slot-block'));

  /* A photo window's zoom and turn live under the preview rather than in the
     form, so they are found by the window's number instead of by looking
     inside its block. Everything else about the window — the file field, the
     chosen picture's name — is still in the form where the customer chose it. */
  var photoTools = {};
  Array.prototype.forEach.call(document.querySelectorAll('#photo-tools .ptools'), function (tools) {
    photoTools[Number(tools.dataset.slot)] = tools;
  });
  function toolsOf(i){ return photoTools[i] || null; }

  /**
   * Where the zoom and turn of a photograph sit.
   *
   * On a phone the preview is at the top and the form below it, and a
   * customer who had just chosen a picture never connected the two: several
   * told the owner they had not realised the box above was already wearing
   * their photograph, let alone that it could be moved. So on a narrow screen
   * the controls go under the box, where the thing they change is.
   *
   * On a wide screen the box is already beside the form and stays in sight
   * while it is scrolled — there the controls belong next to the field the
   * customer is working in, and putting them in the stuck column would only
   * push their lower half below the fold, where a stuck column never
   * scrolls. The nodes are moved rather than copied, so every handler
   * bound to them survives the journey.
   */
  var narrow = window.matchMedia('(max-width: 959px)');
  function placeTools(){
    Object.keys(photoTools).forEach(function (key) {
      var tools = photoTools[key];
      var home = narrow.matches
        ? document.getElementById('photo-tools')
        : document.querySelector('.slot-block[data-slot="' + key + '"]');
      if (home && tools.parentNode !== home) home.appendChild(tools);
    });
  }
  placeTools();
  if (narrow.addEventListener) narrow.addEventListener('change', placeTools);
  else if (narrow.addListener) narrow.addListener(placeTools);

  /**
   * Brings the photograph, and the handles that move it, in front of him.
   *
   * Only when they are not already there, only the first time a window is
   * filled, and never while he is typing — a page that jumps under a raised
   * keyboard loses him the field he was in. The picture and its controls
   * together when both fit on the screen; when they do not, the controls,
   * with as much of the picture above them as there is room for.
   */
  function showThePreview(tools){
    var stage = document.getElementById('stage');
    if (!stage || !narrow.matches) return;

    var typing = document.activeElement;
    if (typing && /^(INPUT|TEXTAREA|SELECT)$/.test(typing.tagName) && typing.type !== 'file') return;

    var top = stage.getBoundingClientRect().top;
    var foot = (tools || stage).getBoundingClientRect().bottom;
    var room = window.innerHeight;
    if (top > 0 && foot < room) return;

    var bothFit = (foot - top) <= room - 16;
    var target = bothFit ? stage : (tools || stage);

    try {
      target.scrollIntoView({ behavior: 'smooth', block: bothFit ? 'start' : 'end' });
    } catch (e) {
      target.scrollIntoView();
    }
  }
  var textInputs = Array.prototype.slice.call(document.querySelectorAll('.text-input'));

  var template = new Image(), templateReady = false;
  var overlay = new Image(), overlayReady = false;
  var bgImg = new Image(), bgReady = false;
  var mockupCanvas = document.createElement('canvas');
  var layerImages = {};
  function layerImage(url){
    if (!layerImages[url]) {
      layerImages[url] = new Image();
      layerImages[url].onload = function(){ draw(); };
      layerImages[url].src = url;
    }
    return layerImages[url];
  }
  function drawShapes(mctx, list){
    (list || []).forEach(function(s){ NefisBox.drawShape(mctx, s); });
  }

  function drawLayers(mctx, list){
    (list || []).forEach(function(l){ NefisBox.drawLayer(mctx, layerImage(l.url), l); });
  }

  /* One of the customer's windows: the night sky, a place on the map, or the
     photograph he uploaded. `i` is the window's own number — the field that
     fills it — and never its place in the stack. */
  function drawArea(mctx, area, i){
    if (!area) return;
    if (area.fill === 'sky') { drawSkyInArea(mctx, area); return; }
    if (area.fill === 'map') { drawMapInArea(mctx, area); return; }
    if (photos[i]) drawPhotoInArea(mctx, area, photos[i]);
  }

  /* A caption. `i` is its number among the captions: `.text-input` is worn by
     the sky and map fields too, so this index may not be counted from the
     stack. */
  function drawTextSlot(mctx, t, i){
    if (!t) return;
    var input = textInputs[i];
    if (input && input.value) NefisBox.drawText(mctx, input.value, t);
  }
  /* Pictures of the owner's mockup scenes, and the scratch canvases their
     warps are drawn in (one set for the big view, one per thumbnail). */
  var sceneImages = {}, sceneCache = {}, thumbCaches = {};
  function sceneImage(url){
    if (!url) return null;
    if (!sceneImages[url]) {
      sceneImages[url] = new Image();
      sceneImages[url].onload = function(){ draw(); };
      sceneImages[url].src = url;
    }
    return sceneImages[url];
  }
  var activeAngle = 0;

  /* One entry per photo slot, kept across angle switches. Zoom is a multiple of
     the cutout's own fit and the pan is a share of the cutout's size, so the
     same framing carries from the flat design into every mockup. */
  var photos = [];
  for (var i = 0; i < SLOT_COUNT; i++) {
    photos.push({ img: null, scale: 1, rotate: 0, flip: false, panX: 0, panY: 0, faceBox: null, framed: false });
  }

  /* The controls live in their own closure further down the page; this is
     how the night they collect reaches the drawing. */
  var MONTHS = @json(\App\Support\Sky::MONTHS);

  /* The captions the sky fills in: the coordinates of the place and the date
     of the night, written the way they are printed. The shop works the same
     strings out again on its own side, so a changed field cannot change what
     is made. */
  function autoCaption(kind){
    /* A design holds the sky or a place, never both; whichever it is answers
       the same four captions. */
    var a = sky || spot;
    if (!a) return '';
    if (kind === 'place') return a.place || '';
    if (kind === 'coords') {
      /* Whichever renderer this design loaded knows how to write a
         coordinate; a map design never loads the star catalogue. */
      var pen = window.NefisStarMap || window.NefisStreetMap;
      if (a.lat == null || !pen) return '';

      return pen.coordinates(a.lat, a.lon);
    }
    if (!a.date) return '';
    var d = String(a.date).split('-');
    var hour = a.withTime && a.time ? ', ' + a.time : '';
    if (kind === 'date') return (d[2] || '') + '.' + (d[1] || '') + '.' + (d[0] || '') + hour;
    if (kind === 'date_long') return Number(d[2]) + ' ' + (MONTHS[Number(d[1]) - 1] || '') + ' ' + d[0] + hour;

    return '';
  }

  /* The place the customer named, straight into the drawing. */
  window.nefisMap = function(next){
    if (!spot) return;
    Object.keys(next).forEach(function(k){ spot[k] = next[k]; });
    document.querySelectorAll('[data-auto]').forEach(function(el){
      el.value = autoCaption(el.dataset.auto);
    });
    draw();
  };

  window.nefisSky = function(next){
    if (!sky) return;
    sky.date = next.date || sky.date;
    sky.time = next.time || sky.time;
    sky.lat = next.lat;
    sky.lon = next.lon;
    sky.tz = next.tz;
    if (next.place !== undefined) sky.place = next.place;
    document.querySelectorAll('[data-auto]').forEach(function(el){
      el.value = autoCaption(el.dataset.auto);
    });
    /* Choosing the place is what fills a map window, so the button that was
       waiting for it opens here. */
    if (! cutting && allSlotsFilled()) { addBtn.disabled = false; markAdd(false); }
    draw();
  };

  function currentAngle(){ return ANGLES[activeAngle]; }
  function areaFor(slotIndex){ return currentAngle().areas[slotIndex] || null; }

  /* What the preview shows is what the shop has to make: the zoom, turn,
     mirror and shift of each photo go with it, in the window's own units.
     Filled on the way out, in capture, before any other submit handler can
     stop or redirect the form. */
  document.getElementById('customize-form').addEventListener('submit', function(){
    document.querySelectorAll('.slot-block[data-slot]').forEach(function(block){
      var i = Number(block.dataset.slot), st = photos[i], area = areaFor(i), field = block.querySelector('.photo-frame');
      if (!field || !st || !st.img) return;
      field.value = JSON.stringify({
        scale: +(st.scale || 1).toFixed(3), rotate: +(st.rotate || 0).toFixed(1), flip: !!st.flip,
        panX: +(st.panX || 0).toFixed(3), panY: +(st.panY || 0).toFixed(3),
        ratio: area ? +(area.w / area.h).toFixed(3) : 1, shape: area && area.shape === 'ellipse' ? 'ellipse' : 'rectangle'
      });
    });
  }, true);

  /* ---------- fonts ---------- */
  ANGLES.forEach(function(a){
    a.texts.forEach(function(t){
      if (!t.fontFile || !t.fontFamily) return;
      try {
        new FontFace(t.fontFamily, 'url(' + t.fontFile + ')').load().then(function(f){
          document.fonts.add(f);
          draw();
        }).catch(function(){});
      } catch (e) {}
    });
  });

  /* ---------- geometry ---------- */
  function coverScale(area, imgW, imgH){
    var rotRad = area.rotation * Math.PI / 180;
    var cosA = Math.abs(Math.cos(rotRad));
    var sinA = Math.abs(Math.sin(rotRad));
    var boundW = area.w * cosA + area.h * sinA;
    var boundH = area.w * sinA + area.h * cosA;
    return Math.max(boundW / imgW, boundH / imgH);
  }

  /* The window's night sky, worked out for the moment the customer named.
     Drawn straight into the flat design, so every scene and the print file
     get it without knowing anything about stars. */
  function drawSkyInArea(mctx, area){
    if (!window.NefisStarMap || !sky) return;
    var boxed = area.shape === 'full' || area.shape === 'rectangle';
    var d = boxed ? Math.max(area.w, area.h) : Math.min(area.w, area.h);
    mctx.save();
    mctx.translate(area.x + area.w / 2, area.y + area.h / 2);
    mctx.rotate(area.rotation * Math.PI / 180);
    window.NefisStarMap.draw(mctx, {
      date: sky.date, time: sky.time, tzOffset: sky.tz, lat: sky.lat, lon: sky.lon,
      shape: area.shape === 'heart' ? 'heart' : (boxed ? area.shape : 'circle'),
      style: area.skyStyle || 'night', ring: area.skyRing,
      lines: sky.lines !== false, labels: !! sky.labels, milkyWay: !! sky.milky, heart: !! sky.heart,
      labelLang: @json(\App\Support\Locale::current() === 'ru' ? 'ru' : (\App\Support\Locale::current() === 'en' ? 'en' : 'la')),
      size: d, radius: d / 2, cx: 0, cy: 0, page: false,
      box: { x: -area.w / 2, y: -area.h / 2, w: area.w, h: area.h }
    });
    mctx.restore();
  }

  /* The streets around the place, drawn into the flat design just as the sky
     is, so every scene and the print file get it for free. */
  /* How far the finger has pushed the map since the last picture, and how
     big a picture pixel came out on the window — the two numbers that turn a
     drag back into a place on earth. */
  var mapPush = { x: 0, y: 0, drawn: 0 };

  function drawMapInArea(mctx, area){
    if (!window.NefisStreetMap || !spot) return;
    var boxed = area.shape === 'full' || area.shape === 'rectangle' || area.shape === 'home';
    var d = boxed ? Math.max(area.w, area.h) : Math.min(area.w, area.h);
    mctx.save();
    mctx.translate(area.x + area.w / 2, area.y + area.h / 2);
    mctx.rotate(area.rotation * Math.PI / 180);
    var drew = window.NefisStreetMap.draw(mctx, {
      lat: spot.lat, lon: spot.lon, zoom: spot.zoom || area.mapZoom || 15,
      shape: area.shape === 'heart' ? 'heart' : (boxed ? area.shape : 'circle'),
      style: area.mapStyle || 'ink',
      marker: spot.marker || area.mapMarker || 'heart', pin: spot.pin !== false,
      size: d, radius: d / 2, cx: 0, cy: 0, page: false,
      box: { x: -area.w / 2, y: -area.h / 2, w: area.w, h: area.h },
      /* More ground than the window shows, so a drag has something to pull
         in rather than emptiness. */
      margin: 1.6,
      /* The service takes the same three or four seconds whatever the size,
         so the preview asks only for what the screen can show. */
      quality: 420,
      offsetX: mapPush.x, offsetY: mapPush.y,
      onReady: function(){ draw(); }
    });
    if (drew && drew.drawn) mapPush.drawn = drew.drawn;
    mctx.restore();
  }

  function drawPhotoInArea(mctx, area, state){
    var img = state.img;
    if (!img) return;
    var acx = area.x + area.w / 2;
    var acy = area.y + area.h / 2;
    var rotRad = area.rotation * Math.PI / 180;
    var isEllipse = area.shape === 'ellipse';

    /* An oval cutout keeps the photo upright — a tilted face looks unnatural —
       while a rectangular one carries the design's own tilt. The customer's
       own rotation is applied on top of whichever it is. */
    var baseDeg = isEllipse ? 0 : area.rotation;
    var photoRad = (baseDeg + (state.rotate || 0)) * Math.PI / 180;
    var fit = isEllipse
      ? coverScale(area, img.width, img.height)
      : Math.max(area.w / img.width, area.h / img.height);
    var s = fit * state.scale;

    mctx.save();
    mctx.translate(acx, acy);
    mctx.rotate(rotRad);
    mctx.beginPath();
    if (isEllipse) mctx.ellipse(0, 0, area.w / 2, area.h / 2, 0, 0, Math.PI * 2);
    else mctx.rect(-area.w / 2, -area.h / 2, area.w, area.h);
    mctx.clip();
    mctx.rotate(-rotRad);

    mctx.translate((state.panX || 0) * area.w, (state.panY || 0) * area.h);
    mctx.rotate(photoRad);
    if (state.flip) mctx.scale(-1, 1);
    mctx.drawImage(img, -img.width * s / 2, -img.height * s / 2, img.width * s, img.height * s);
    mctx.restore();
  }

  /* Renders artwork + photos + overlay + text at the template's own resolution. */
  function renderMockup(){
    var a = currentAngle();
    mockupCanvas.width = a.tw;
    mockupCanvas.height = a.th;
    var mctx = mockupCanvas.getContext('2d');
    mctx.clearRect(0, 0, a.tw, a.th);

    if (a.url && templateReady) mctx.drawImage(template, 0, 0, a.tw, a.th);

    if (a.stack && a.stack.length) {
      /* The design as the owner arranged it: one order over artwork, shapes,
         the customer's windows and the captions together. */
      a.stack.forEach(function(e){
        if (e.kind === 'layer') { NefisBox.drawLayer(mctx, layerImage(e.layer.url), e.layer); return; }
        if (e.kind === 'shape') { NefisBox.drawShape(mctx, e.shape); return; }
        if (e.kind === 'area') { drawArea(mctx, a.areas[e.i], e.i); return; }
        drawTextSlot(mctx, a.texts[e.i], e.i);
      });
    } else {
      /* A design from before the stack — or a product the numbering has not
         reached yet. Drawn in the six bands, exactly as it always was. */
      drawLayers(mctx, a.layers && a.layers.below);
      drawShapes(mctx, a.shapes && a.shapes.below);
      a.areas.forEach(function(area, i){ drawArea(mctx, area, i); });
      /* Foreground artwork (frames, fades, props) must cover the photo edges. */
      drawShapes(mctx, a.shapes && a.shapes.above);
      drawLayers(mctx, a.layers && a.layers.above);
      if (a.overlay && overlayReady) mctx.drawImage(overlay, 0, 0, a.tw, a.th);
      a.texts.forEach(function(t, i){ drawTextSlot(mctx, t, i); });
    }

    return mockupCanvas;
  }

  /* The flat design as it is printed — the picture a live photo's camera looks for. */
  window.nefisDesign = function(){
    var c = document.createElement('canvas');
    var m = renderMockup();
    c.width = m.width; c.height = m.height;
    c.getContext('2d').drawImage(m, 0, 0);
    return c;
  };

  function draw(){
    // Design coordinates in, painted pixels out.
    ctx.setTransform(drawScale, 0, 0, drawScale, 0, 0);
    ctx.clearRect(0, 0, logicalW, logicalH);
    var a = currentAngle();

    if (a.scene) {
      /* The owner's mockup: the box design corner-pinned onto a rendered box. */
      NefisScene.drawScene(ctx, a.scene, renderMockup(), sceneImage, sceneCache, { boxColor: a.boxColor });
    } else if (a.bg) {
      if (bgReady) ctx.drawImage(bgImg, 0, 0, logicalW, logicalH);
      var mockup = renderMockup();
      var box = a.boxArea, cb = a.contentBox;
      var scale = box.w / cb.w;
      /* Undo the art's own rotation inside its template canvas, scale it to the
         scene's cutout, then reapply the cutout's tilt. */
      ctx.save();
      ctx.translate(box.x + box.w / 2, box.y + box.h / 2);
      ctx.rotate(box.rotation * Math.PI / 180);
      ctx.scale(scale, scale);
      ctx.rotate(-cb.rotation * Math.PI / 180);
      ctx.translate(-(cb.x + cb.w / 2), -(cb.y + cb.h / 2));
      ctx.drawImage(mockup, 0, 0, a.tw, a.th);
      ctx.restore();
    } else {
      ctx.drawImage(renderMockup(), 0, 0, logicalW, logicalH);
    }
    scheduleThumbs();
  }

  /* Thumbnails show the customer's own box in every scene. Every view of a
     box shares one design, so the mockup just drawn serves them all. */
  var thumbCanvases = Array.prototype.slice.call(document.querySelectorAll('.angle-thumb canvas'));
  var thumbTimer = null;
  function scheduleThumbs(){
    if (!thumbCanvases.length) return;
    clearTimeout(thumbTimer);
    thumbTimer = setTimeout(drawThumbs, 250);
  }
  function drawThumbs(){
    var design = mockupCanvas;
    if (!design.width) return;
    thumbCanvases.forEach(function(tc){
      var i = Number(tc.parentNode.dataset.angle), a = ANGLES[i];
      var sw = a.scene ? a.scene.w : a.tw, sh = a.scene ? a.scene.h : a.th;
      var s = 112 / Math.min(sw, sh);
      tc.width = Math.round(sw * s);
      tc.height = Math.round(sh * s);
      var tctx = tc.getContext('2d');
      tctx.clearRect(0, 0, tc.width, tc.height);
      if (a.scene) {
        NefisScene.drawScene(tctx, NefisScene.scaled(a.scene, s), design, sceneImage, thumbCaches[i] || (thumbCaches[i] = {}), { boxColor: a.boxColor });
      } else {
        tctx.drawImage(design, 0, 0, tc.width, tc.height);
      }
    });
  }

  /* ---------- angles ---------- */
  function loadAngle(index){
    activeAngle = index;
    var a = ANGLES[index];

    templateReady = false;
    if (a.url) {
      template = new Image();
      template.onload = function(){ templateReady = true; draw(); };
      template.src = a.url;
    }

    overlayReady = false;
    if (a.overlay) {
      overlay = new Image();
      overlay.onload = function(){ overlayReady = true; draw(); };
      overlay.src = a.overlay;
    }

    if (a.scene) {
      sizeCanvas(a.scene.w, a.scene.h);
    } else if (a.bg) {
      sizeCanvas(a.bgW, a.bgH);
      bgReady = false;
      bgImg = new Image();
      bgImg.onload = function(){ bgReady = true; draw(); };
      bgImg.src = a.bg;
    } else {
      sizeCanvas(a.tw, a.th);
    }

    angleThumbs.forEach(function(btn){
      btn.classList.toggle('active', Number(btn.dataset.angle) === index);
    });

    photos.forEach(function(state, i){
      if (!state.img) return;
      /* What the customer framed by hand stays; only automatic face framing
         follows this view's own cutout. */
      var area = areaFor(i);
      if (!state.framed && area && (area.shape === 'ellipse' || area.cutout) && state.faceBox) frameOnFace(i, state.faceBox);
      var tools = toolsOf(i);
      var zoom = tools && tools.querySelector('.zoom-range');
      if (zoom) zoom.value = Math.round(state.scale * 100);
      var rot = tools && tools.querySelector('.rotate-range');
      if (rot) rot.value = state.rotate || 0;
    });

    draw();
  }

  function frameOnFace(slotIndex, box){
    var area = areaFor(slotIndex);
    var state = photos[slotIndex];
    if (!area || !state.img) return;

    var faceCx = box.x + box.width / 2;
    var faceCy = box.y + box.height / 2;
    /* pad beyond the strict face box so hair/chin stay in frame */
    var boxW = box.width * 1.5;
    var boxH = box.height * 1.9;
    var faceCenterBias = -0.05;

    var desiredScale = Math.max(area.w / boxW, area.h / boxH);
    var baseScale = coverScale(area, state.img.width, state.img.height);

    state.scale = desiredScale / baseScale;
    state.panX = desiredScale * (state.img.width / 2 - faceCx) / area.w;
    state.panY = desiredScale * (state.img.height / 2 - (faceCy + box.height * faceCenterBias)) / area.h;

    var tools = toolsOf(slotIndex);
    var zoom = tools && tools.querySelector('.zoom-range');
    if (zoom) zoom.value = Math.round(state.scale * 100);
  }

  /* What the background cutter found, one per window, spent on the next
     framing. See the handler that fills it. */
  var faceFromCut = [];

  /**
   * Puts the face where the design wants it — in the oval, on the drawn body —
   * without the customer dragging anything.
   *
   * Finding the face is tried three ways before giving up, because one way is
   * not enough: the page's detector is trained on faces that fill the frame,
   * and a photograph taken from across a room has a face a tenth of that. So
   * it is asked again at a larger input size and a lower bar, and failing that
   * we fall back on the box the background cutter already found with a
   * different model — in a cut window it has looked at this very picture.
   *
   * When none of the three finds a face the customer is told so, because the
   * alternative is a head sitting off the body with nothing said about it.
   */
  function applyAutoFraming(slotIndex, img){
    var state = photos[slotIndex];
    state.faceBox = null;
    state.scale = 1;
    state.panX = 0;
    state.panY = 0;
    state.framed = false;
    state.flip = false;

    var fromCut = faceFromCut[slotIndex] || null;
    faceFromCut[slotIndex] = null;

    var area = areaFor(slotIndex);
    if (!area || (area.shape !== 'ellipse' && !area.cutout)) return;

    var search;
    if (typeof faceapi === 'undefined') {
      search = Promise.resolve(null);
    } else {
      search = ensureFaceModel().then(function(){
        return faceapi.detectSingleFace(img, new faceapi.TinyFaceDetectorOptions());
      }).then(function(det){
        if (det) return det.box;
        /* Nothing at arm's length: look again further away. */
        return faceapi.detectSingleFace(img, new faceapi.TinyFaceDetectorOptions({
          inputSize: 608, scoreThreshold: 0.3,
        })).then(function(far){ return far ? far.box : null; });
      }).catch(function(){ return null; });
    }

    search.then(function(box){
      if (photos[slotIndex].img !== img) return;      // a newer photo won
      box = box || fromCut;

      if (!box) {
        var tools = toolsOf(slotIndex);
        var hint = tools && tools.querySelector('.slot-hint');
        if (hint) {
          hint.hidden = false;
          hint.textContent = @json(__('Üz tapılmadı — şəkli özünüz sürükləyib yerinə salın.'));
        }
        return;
      }

      photos[slotIndex].faceBox = box;
      frameOnFace(slotIndex, box);
      draw();
    });
  }

  /* A map design is ready once the shop knows WHERE — either a point he
     tapped or dragged, or simply a name he typed, which the shop looks up
     itself when the order arrives. */
  function placeMissing(){
    if (!spot || spot.lat != null) return false;
    var box = document.getElementById('map-search');
    return ! (box && box.value.trim().length >= 2);
  }

  function allSlotsFilled(){
    /* A window holding the sky or a place needs nothing uploaded: it fills
       itself. A place does have to be named, though. */
    if (placeMissing()) return false;

    return photos.every(function(p, i){ return SKY_SLOT[i] || MAP_SLOT[i] || p.img !== null; });
  }

  /* Said once on load as well: a design whose only window is the sky has
     nothing to wait for, and the button would otherwise stay shut because
     nothing is ever uploaded to open it. */
  if (! cutting && allSlotsFilled()) {
    addBtn.disabled = false;
    markAdd(false);
  }

  /* The photo inputs are required and hidden under the preview. The browser
     refuses such a form before any submit handler runs and says nothing the
     customer can see ("An invalid form control is not focusable"), so the
     refusal is caught here — `invalid` does not bubble, hence the capture —
     and answered with the line under the button. */
  var customizeForm = document.getElementById('customize-form');
  function pointAtEmptySlot(index){
    markAdd(true);
    var block = slotBlocks.filter(function(b){ return Number(b.dataset.slot) === index; })[0];
    (block || slotBlocks[0] || addBtn).scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  /* Whatever the browser refuses, the customer hears about. Most of these
     controls are invisible by design — the photo inputs under the preview,
     the video behind its label — and a browser that cannot point at a field
     says nothing at all, which leaves the button looking broken. */
  var WHY = {
    ar_video: @json(__('Canlı şəkil üçün videonu yükləyin, ya da bu seçimi söndürün.')),
    letter_photo: @json(__('Məktub üçün şəkli yükləyin, ya da bu seçimi söndürün.')),
    quantity: @json(__('Neçə ədəd olduğunu yazın.')),
    chocolate_id: @json(__('Şokoladı seçin.'))
  };
  var WHY_ANY = @json(__('Bu xananı doldurun.'));

  customizeForm.addEventListener('invalid', function(e){
    var field = e.target;
    if (! field || ! field.name) return;
    var slot = /^photos\[(\d+)\]$/.exec(field.name);
    e.preventDefault();

    if (slot) { pointAtEmptySlot(Number(slot[1])); return; }

    if (addHint) {
      addHint.hidden = false;
      addHint.classList.add('bad');
      addHint.textContent = WHY[field.name] || field.validationMessage || WHY_ANY;
    }
    var block = field.closest('.slot-block, .extra-row, .field, label') || field.parentElement;
    (block || addBtn).scrollIntoView({ behavior: 'smooth', block: 'center' });
  }, true);
  customizeForm.addEventListener('submit', function(e){
    if (e.defaultPrevented || allSlotsFilled()) return;
    e.preventDefault();
    if (placeMissing()) {
      // The one field that is missing, shown and focused — the page used to
      // scroll to the button the customer had just tapped.
      var box = document.getElementById('map-search');
      markAdd(true);
      (document.getElementById('map-block') || box).scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (box) { try { box.focus({ preventScroll: true }); } catch (err) { box.focus(); } }

      return;
    }
    pointAtEmptySlot(photos.findIndex(function(p){ return p.img === null; }));
  });

  slotBlocks.forEach(function(block){
    var index = Number(block.dataset.slot);
    var input = block.querySelector('.photo-input');
    if (!input) return;          // not a photo window, whatever else it is
    var label = block.querySelector('.upload-label');
    /* The handles that move the picture — under the box on a phone, beside
       this field on a computer; see placeTools(). */
    var tools = toolsOf(index) || block;
    var zoomRow = tools.querySelector('.zoom-row');
    var zoom = tools.querySelector('.zoom-range');
    var rotateRow = tools.querySelector('.rotate-row');
    var rotate = tools.querySelector('.rotate-range');
    var rotateReset = tools.querySelector('.rotate-reset');
    var flipBtn = tools.querySelector('.flip-btn');
    /* Two lines, and they say different things. `note` is beside the field:
       the file is being converted, is being made smaller, or will not open.
       `hint` is under the picture: what he can now do with it. The first is
       written before there is anything to show, so it cannot live inside a
       block that is still hidden. */
    var note = block.querySelector('.slot-note');
    var hint = tools.querySelector('.slot-hint');
    var fixBg = tools.querySelector('.fix-bg');
    var labelWas = label.textContent;
    var hintWas = hint ? hint.textContent : '';
    /* Says a thing and shows itself; says nothing and gets out of the way. */
    function say(words){
      if (!note) return;
      note.textContent = words || '';
      note.hidden = ! words;
    }
    var thumb = block.querySelector('.uc-thumb');

    /* The chosen photograph, small enough to sit on the folded line.
       Drawn down to 96 px first: a data URL of the picture itself would be
       several megabytes of base64, which is the thing that made iOS throw
       this page away in the first place. */
    function showChosen(pic){
      block.classList.add('has-photo');
      if (!thumb || !pic) return;
      try {
        var c = document.createElement('canvas');
        var w = pic.naturalWidth || pic.width, h = pic.naturalHeight || pic.height;
        if (!w || !h) return;
        var s = 96 / Math.max(w, h);
        c.width = Math.max(1, Math.round(w * s));
        c.height = Math.max(1, Math.round(h * s));
        c.getContext('2d').drawImage(pic, 0, 0, c.width, c.height);
        thumb.src = c.toDataURL('image/jpeg', 0.7);
        thumb.hidden = false;
      } catch (e) { /* a thumbnail is a convenience; the line reads without it */ }
    }

    function forgetChosen(){
      block.classList.remove('has-photo');
      if (thumb) { thumb.hidden = true; thumb.removeAttribute('src'); }
    }

    /* A file the browser cannot open: say so and take it out — or the box
       shows its name, the preview stays empty, the hint asks for a photo that
       seems already given, and on a second choice the old picture stays in
       the preview while another one is sent. */
    function badFile(){
      input.value = '';
      photos[index].img = null;
      label.textContent = labelWas;
      forgetChosen();
      if (tools !== block) tools.hidden = true;
      say(@json(__('Bu fayl açılmadı. JPG və ya PNG şəkil seçin.')));
      addBtn.disabled = true;
      markAdd();
      draw();
    }

    input.addEventListener('change', function(){
      var file = input.files && input.files[0];
      if (!file) return;
      label.textContent = file.name;

      /* Every iPhone photographs in HEIC, and no browser will draw one into a
         canvas — which is what the box, the cut-out and the preview all need.
         It is turned into a JPEG here, before anything else touches it, and
         comes back through this same handler as an ordinary picture. The
         converted file is a .jpg, so this cannot run twice on one photo. */
      if (window.NefisPhoto && window.NefisPhoto.isHeic && window.NefisPhoto.isHeic(file)
          && typeof DataTransfer !== 'undefined') {
        say(@json(__('Şəkil hazırlanır, bir neçə saniyə…')));
        window.NefisPhoto.toJpeg(file).then(function (jpeg) {
          var box = new DataTransfer();
          box.items.add(jpeg);
          input.files = box.files;
          input.dispatchEvent(new Event('change'));
        }).catch(function(){ badFile(); });
        return;
      }

      /* A phone photo weighs ten to eighteen megabytes, and the shop refuses
         it only after the upload — with a refusal that comes back without
         the customer's other files. Anything over the limit is re-encoded
         here, at a size that still prints, and goes in instead. It comes back
         through this same handler, marked, so it is not shrunk twice. */
      if (file.size > PHOTO_MAX_BYTES && !file.__shrunk && window.NefisPhoto && typeof DataTransfer !== 'undefined') {
        say(@json(__('Şəkil kiçildilir…')));
        window.NefisPhoto.load(file, 3000).then(function(pic){
          var c = pic;
          if (!pic.tagName || pic.tagName !== 'CANVAS') {
            c = document.createElement('canvas');
            c.width = pic.naturalWidth || pic.width;
            c.height = pic.naturalHeight || pic.height;
            c.getContext('2d').drawImage(pic, 0, 0, c.width, c.height);
          }
          return new Promise(function(ok, bad){ c.toBlob(function(b){ b ? ok(b) : bad(new Error('blob')); }, 'image/jpeg', 0.9); });
        }).then(function(b){
          var small = new File([b], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
          small.__shrunk = true;
          var box = new DataTransfer();
          box.items.add(small);
          input.files = box.files;
          input.dispatchEvent(new Event('change'));
        }).catch(function(){ badFile(); });
        return;
      }

      /* A face slot keeps only the head: the background is cut away here, in
         the customer's own browser, and the cut-out picture is what is sent.
         The cut picture comes back through this same handler, so one flag
         marks that round and is cleared at once — otherwise the second photo
         a customer picks would go in uncut. */
      var area = areaFor(index);
      var alreadyCut = input.dataset.processed === '1';
      input.dataset.processed = '';
      if (!alreadyCut && area && area.cutout && window.NefisCutout) {
        say(@json(__('Şəkil hazırlanır, bir neçə saniyə…')));
        if (fixBg) fixBg.hidden = true;
        cutting++;
        addBtn.disabled = true;
        markAdd();
        /* prepare() answers with null instead of throwing, so every way out
           of it has to come through here or the button never opens again. */
        var settled = false;
        var settle = function(){
          if (settled) return;
          settled = true;
          cutting--;
          if (!cutting && allSlotsFilled()) addBtn.disabled = false;
          markAdd();
        };
        window.NefisCutout.prepare(file).then(function(cut){
          if (!cut) {
            /* Better to say so than to leave a square photo on a drawn body. */
            say(@json(__('Fonu kəsmək alınmadı. Şəkli özünüz yerləşdirin və ya fonu sadə olan başqa şəkil seçin.')));
            settle();
            return;
          }
          /* The cutter already found the face to make this crop. Kept here so
             the framing below can fall back on it when the page's own, closer-
             ranged detector finds nothing in the same picture. */
          faceFromCut[index] = cut.faceBox || null;
          var box = new DataTransfer();
          box.items.add(cut);
          input.dataset.processed = '1';
          input.files = box.files;
          /* Freed before the picture goes back through this handler, so the
             reader that follows finds nothing left to wait for. */
          settle();
          input.dispatchEvent(new Event('change'));
          if (hint) hint.textContent = @json(__('Fon kəsildi. Şəkli sürükləyib böyüdə bilərsiniz.'));
          /* Whatever the machine left behind, the customer wipes himself. */
          if (fixBg) fixBg.hidden = false;
        }).catch(function(){
          say(@json(__('Fonu kəsmək alınmadı. Şəkli özünüz yerləşdirin və ya fonu sadə olan başqa şəkil seçin.')));
          settle();
        });
      }

      /* A photograph off a phone is twelve to forty-eight megapixels. Read
         as a data URL it becomes a base64 string of several megabytes and a
         bitmap of tens of megabytes on top, and iOS Safari answers that by
         quietly throwing the page away and loading it again — which is what
         a customer saw a few seconds after choosing a picture.

         So: no data URL, and the preview keeps a copy cut down to a size a
         phone can carry. The file itself is sent to us untouched, so nothing
         about the printing changes. */
      window.NefisPhoto.load(file, PREVIEW_MAX).then(function(shown){
        photos[index].img = shown;
        showChosen(shown);
        applyAutoFraming(index, shown);
        /* Brought forward only the first time this window is filled: a
           customer changing a photograph he can already see does not want
           the page moving under him. */
        var firstTime = tools !== block && tools.hidden;
        if (tools !== block) tools.hidden = false;
        if (zoomRow) zoomRow.hidden = false;
        if (rotateRow) rotateRow.hidden = false;
        if (rotate) rotate.value = 0;
        if (firstTime) showThePreview(tools);
        /* Back to the slot's own words: this line may have been left saying
           the photo was being shrunk, or that the last file would not open —
           both of which are over by the time the picture is in. The cut-out
           branch writes its own ending, so it is left alone. */
        if (! cutting) say('');
        if (hint){ hint.hidden = false; if (! cutting) hint.textContent = hintWas; }
        if (allSlotsFilled() && !cutting) addBtn.disabled = false;
        markAdd();
        draw();
      }).catch(function(){ badFile(); });
    });

    if (fixBg) {
      fixBg.addEventListener('click', function(){
        var current = input.files && input.files[0];
        if (!current || !window.NefisBrush) return;
        window.NefisBrush.open(current).then(function(fixed){
          if (!fixed) return;
          var box = new DataTransfer();
          box.items.add(fixed);
          input.dataset.processed = '1';
          input.files = box.files;
          input.dispatchEvent(new Event('change'));
        });
      });
    }

    if (zoom) {
      zoom.addEventListener('input', function(){
        photos[index].scale = zoom.value / 100;
        photos[index].framed = true;
        draw();
      });
    }

    if (rotate) {
      rotate.addEventListener('input', function(){
        photos[index].rotate = Number(rotate.value);
        draw();
      });
    }

    if (rotateReset) {
      rotateReset.addEventListener('click', function(){
        photos[index].rotate = 0;
        rotate.value = 0;
        draw();
      });
    }

    if (flipBtn) {
      flipBtn.addEventListener('click', function(){
        photos[index].flip = !photos[index].flip;
        flipBtn.setAttribute('aria-pressed', photos[index].flip ? 'true' : 'false');
        draw();
      });
    }
  });

  function formatTime(v){
    var d = String(v).replace(/\D/g, '').slice(0, 4);
    return d.length > 2 ? d.slice(0, 2) + ':' + d.slice(2) : d;
  }

  textInputs.forEach(function(input){
    input.addEventListener('input', function(){
      if (input.classList.contains('time-input')) input.value = formatTime(input.value);
      /* A name the design repeats is typed once and fills every copy. */
      var key = input.getAttribute('data-link');
      if (key) {
        textInputs.forEach(function(other){
          if (other !== input && other.getAttribute('data-link') === key) other.value = input.value;
        });
      }
      draw();
    });
  });

  loadAngle(0);

  if (anglePrev) {
    anglePrev.addEventListener('click', function(){
      loadAngle((activeAngle - 1 + ANGLES.length) % ANGLES.length);
    });
  }
  if (angleNext) {
    angleNext.addEventListener('click', function(){
      loadAngle((activeAngle + 1) % ANGLES.length);
    });
  }
  angleThumbs.forEach(function(btn){
    btn.addEventListener('click', function(){ loadAngle(Number(btn.dataset.angle)); });
  });

  /**
   * The box turns by itself until somebody takes hold of it.
   *
   * Most of a design's work is on its other sides, and a customer who lands on
   * the page has no reason to guess that the little arrows turn it. So it
   * turns on its own — and stops for good at the first sign that he would
   * rather drive: a touch of the picture, an arrow, a thumbnail, or a hand on
   * the controls underneath. After that the view he chose is the view he keeps.
   *
   * A hidden tab does not turn: a page left open behind others should not
   * redraw a box a thousand times for nobody.
   */
  var turning = null;
  function stopTurning(){
    if (!turning) return;
    clearInterval(turning);
    turning = null;
  }

  if (ANGLES.length > 1) {
    turning = setInterval(function(){
      if (document.hidden) return;
      loadAngle((activeAngle + 1) % ANGLES.length);
    }, 4000);

    var stageEl = document.getElementById('stage');
    if (stageEl) {
      ['pointerdown', 'wheel', 'touchstart'].forEach(function(evt){
        stageEl.addEventListener(evt, stopTurning, { passive: true });
      });
    }
    if (anglePrev) anglePrev.addEventListener('click', stopTurning);
    if (angleNext) angleNext.addEventListener('click', stopTurning);
    angleThumbs.forEach(function(btn){ btn.addEventListener('click', stopTurning); });
    /* #photo-tools too: on a phone the handles sit outside every slot
       block, and touching them must stop the box turning by itself. */
    Array.prototype.forEach.call(document.querySelectorAll('.slot-block, #photo-tools'), function (block) {
      block.addEventListener('pointerdown', stopTurning, { passive: true });
    });
  }

  /* ---------- drag to reposition ---------- */
  var dragSlot = -1, lastX = 0, lastY = 0;

  function toCanvasPixel(clientX, clientY){
    var rect = canvas.getBoundingClientRect();
    return {
      x: (clientX - rect.left) * (logicalW / rect.width),
      y: (clientY - rect.top) * (logicalH / rect.height)
    };
  }

  /* Maps a screen point into the mockup's own coordinate space, undoing the
     background scene's placement first when one is set. */
  function toMockupCoords(clientX, clientY){
    var p = toCanvasPixel(clientX, clientY);
    var a = currentAngle();
    /* On a mockup, undo the corner pin; off the box there is nothing to drag. */
    if (a.scene) return NefisScene.designPoint(a.scene, p.x, p.y, a.tw, a.th);
    if (!a.bg) return p;

    var box = a.boxArea, cb = a.contentBox;
    var scale = box.w / cb.w;
    var dx = p.x - (box.x + box.w / 2);
    var dy = p.y - (box.y + box.h / 2);

    var boxRad = -box.rotation * Math.PI / 180;
    var rx = dx * Math.cos(boxRad) - dy * Math.sin(boxRad);
    var ry = dx * Math.sin(boxRad) + dy * Math.cos(boxRad);
    rx /= scale;
    ry /= scale;

    var cbRad = cb.rotation * Math.PI / 180;
    var ux = rx * Math.cos(cbRad) - ry * Math.sin(cbRad);
    var uy = rx * Math.sin(cbRad) + ry * Math.cos(cbRad);

    return { x: ux + (cb.x + cb.w / 2), y: uy + (cb.y + cb.h / 2) };
  }

  function slotAtPoint(p){
    if (!p) return -1;
    var areas = currentAngle().areas;
    for (var i = areas.length - 1; i >= 0; i--) {
      /* A window holding a place has nothing uploaded into it and would be
         skipped here, yet it is exactly what the finger drags. */
      if (!MAP_SLOT[i] && (!photos[i] || !photos[i].img)) continue;
      var area = areas[i];
      var cx = area.x + area.w / 2;
      var cy = area.y + area.h / 2;
      var rad = -area.rotation * Math.PI / 180;
      var dx = p.x - cx, dy = p.y - cy;
      var lx = dx * Math.cos(rad) - dy * Math.sin(rad);
      var ly = dx * Math.sin(rad) + dy * Math.cos(rad);
      if (area.shape === 'ellipse') {
        if ((lx * lx) / (area.w * area.w / 4) + (ly * ly) / (area.h * area.h / 4) <= 1) return i;
      } else if (Math.abs(lx) <= area.w / 2 && Math.abs(ly) <= area.h / 2) {
        return i;
      }
    }
    return -1;
  }

  function startDrag(clientX, clientY){
    var slot = slotAtPoint(toMockupCoords(clientX, clientY));
    if (slot < 0) return false;
    /* A window holding a place is dragged too, only what moves is the ground
       under it rather than a photograph inside it. */
    if (typeof MAP_SLOT !== 'undefined' && MAP_SLOT[slot] && typeof spot !== 'undefined' && spot && spot.lat != null) {
      dragMap = slot;
      dragSlot = -1;
    } else {
      dragSlot = slot;
      dragMap = -1;
    }
    lastX = clientX;
    lastY = clientY;
    return true;
  }

  /**
   * The finger has let go: the picture has been slid about, and now the shop
   * is told where it ended up and fetches the streets for that place.
   *
   * Nothing is asked for while the finger is still down — that is what made
   * the map crawl behind the hand.
   */
  function endDrag(){
    dragSlot = -1;
    if (dragMap < 0) return;
    dragMap = -1;

    if ((mapPush.x || mapPush.y) && window.NefisStreetMap && spot) {
      var moved = window.NefisStreetMap.dragged(
        spot.lat, spot.lon, spot.zoom || 15, mapPush.x, mapPush.y, mapPush.drawn
      );
      mapPush.x = 0;
      mapPush.y = 0;
      if (window.nefisMapMoved) {
        window.nefisMapMoved(moved.lat, moved.lon);
      }
    }
    draw();
  }

  var dragMap = -1;

  function moveDrag(clientX, clientY){
    if (dragMap >= 0) {
      var p = toMockupCoords(lastX, lastY);
      var q = toMockupCoords(clientX, clientY);
      if (p && q) {
        var area = areaFor(dragMap);
        var turn = area ? -(area.rotation || 0) * Math.PI / 180 : 0;
        var dx = q.x - p.x, dy = q.y - p.y;
        /* The window may sit at an angle; the push is turned into its own
           frame before it is added up. */
        mapPush.x += dx * Math.cos(turn) - dy * Math.sin(turn);
        mapPush.y += dx * Math.sin(turn) + dy * Math.cos(turn);
      }
      lastX = clientX;
      lastY = clientY;
      draw();

      return;
    }
    if (dragSlot < 0) return;
    var a = toMockupCoords(lastX, lastY);
    var b = toMockupCoords(clientX, clientY);
    if (a && b) {
      var area = areaFor(dragSlot);
      if (area) {
        photos[dragSlot].panX += (b.x - a.x) / area.w;
        photos[dragSlot].panY += (b.y - a.y) / area.h;
        photos[dragSlot].framed = true;
      }
    }
    lastX = clientX;
    lastY = clientY;
    draw();
  }

  /* --------------------------------------------------------- two fingers

     The sliders under the photograph are exact, but they are not how a
     person holds a telephone. The customer looks at his own face inside the
     window and wants to make it bigger there, where he is looking — not by
     finding a slider somewhere below the box and watching the result out of
     the corner of his eye.

     So two fingers on the preview zoom the photograph in the window they
     are over, and a twist turns it.

     Only over a window that has a photograph in it. Everywhere else on the
     box two fingers still belong to the browser, so the design can be
     magnified to be looked at; and one finger outside a window still
     scrolls the page, which is the whole reason this canvas sets no
     touch-action of its own.
  */

  /** The zoom slider's own 50–500, as the numbers the state keeps. */
  var MIN_SCALE = 0.5, MAX_SCALE = 5;

  /* A hand that pinches also twists a few degrees without meaning to. The
     turn is ignored until it is plainly deliberate, and then follows the
     fingers from that point on rather than jumping by the dead angle. */
  var TWIST_DEAD = 10;

  var pinch = null;

  /* targetTouches and never touches: the second has every contact on the
     page in it, so a thumb left resting on the slider below the box would
     be read as the second finger of a pinch — and its touchend would go to
     the slider, not here, leaving the pinch running with nobody in it. */
  function onCanvas(e){ return e.targetTouches; }

  function twoFingers(list){
    var a = list[0], b = list[1];
    var dx = b.clientX - a.clientX, dy = b.clientY - a.clientY;

    return {
      x: (a.clientX + b.clientX) / 2,
      y: (a.clientY + b.clientY) / 2,
      span: Math.sqrt(dx * dx + dy * dy),
      deg: Math.atan2(dy, dx) * 180 / Math.PI
    };
  }

  /** The photograph a point of the box is sitting on, if it is on one. */
  function photoUnder(x, y){
    var slot = slotAtPoint(toMockupCoords(x, y));
    if (slot < 0 || !photos[slot] || !photos[slot].img) return -1;
    /* The street map is not pinched: its zoom is a request to the map
       service, and a pinch would ask for new streets sixty times a second. */
    if (typeof MAP_SLOT !== 'undefined' && MAP_SLOT[slot]) return -1;

    return slot;
  }

  /**
   * The street map a point of the box is sitting on, if it is on one.
   *
   * It is held by the same two fingers as a photograph, but only pushed
   * about: its zoom is a fresh request to the map service, and a pinch
   * would ask for new streets sixty times a second.
   */
  function mapUnder(x, y){
    var slot = slotAtPoint(toMockupCoords(x, y));
    if (slot < 0) return -1;
    if (typeof MAP_SLOT === 'undefined' || !MAP_SLOT[slot]) return -1;
    /* The slide's own condition: with no place chosen yet there is no map
       under the window and nothing to push. */
    if (typeof spot === 'undefined' || !spot || spot.lat == null) return -1;

    return slot;
  }

  /** The first of the three points that is over something holdable. */
  function gripUnder(list, g, find){
    var slot = find(g.x, g.y);
    if (slot < 0) slot = find(list[0].clientX, list[0].clientY);
    if (slot < 0) slot = find(list[1].clientX, list[1].clientY);

    return slot;
  }

  function startPinch(list){
    var g = twoFingers(list);
    if (!g.span) return false;

    /* Between the fingers first, and then each finger on its own. A face
       looks out of a window the size of a coin and nobody puts both fingers
       inside it: one lands on the face, the other on the chocolate beside
       it, and that is plainly a pinch of the face. */
    var slot = gripUnder(list, g, photoUnder);
    var map = slot < 0 ? gripUnder(list, g, mapUnder) : -1;
    if (slot < 0 && map < 0) return false;

    /* Any slide still running lets go: what it was holding is in two hands
       now. Through endDrag and not by hand, because a half-finished map
       drag is waiting in mapPush, and dropping dragMap on the floor would
       leave the preview showing streets the order never hears about. */
    endDrag();

    /* The map is pushed about by the two hands through the very machinery
       one finger used to drive: the point between them is the finger. */
    if (map >= 0) {
      dragMap = map;
      dragSlot = -1;
      lastX = g.x;
      lastY = g.y;
    }

    pinch = {
      slot: map >= 0 ? map : slot, map: map >= 0,
      span: g.span, deg: g.deg, x: g.x, y: g.y, twisted: false
    };

    return true;
  }

  /* A finger joined or left and two are still down. The photograph keeps
     the hands it has, measured afresh — and the dead angle comes back, so
     the change of grip is not read as a turn. */
  function regrip(list){
    var g = twoFingers(list);
    if (!g.span) return;
    pinch.span = g.span;
    pinch.deg = g.deg;
    pinch.x = g.x;
    pinch.y = g.y;
    pinch.twisted = false;
    /* The map is pushed by the distance the middle travels, so a new grip
       is where it travels from. Without this the next move would count the
       whole jump from the old middle to the new one. */
    if (pinch.map) { lastX = g.x; lastY = g.y; }
  }

  function movePinch(list){
    var g = twoFingers(list);
    if (!g.span) return;

    /* A map moves and does not grow: however wide the hands open, only
       where the middle of them went is counted. */
    if (pinch.map) {
      moveDrag(g.x, g.y);
      pinch.span = g.span;
      pinch.x = g.x;
      pinch.y = g.y;

      return;
    }

    var area = areaFor(pinch.slot);
    var state = photos[pinch.slot];
    if (!area || !state) return;

    /* Where the hands are on the box. On a view that is a photograph of the
       box this is null off the design itself — a finger on the table beside
       it — and there is then nowhere to anchor the zoom. Growing the
       picture anyway would slide it out from under the hand, so the gesture
       waits, keeping its last good grip, until the fingers are back on the
       box. */
    var here = toMockupCoords(g.x, g.y);
    if (!here) return;

    var was = state.scale || 1;
    /* The slider's own ends — but never tighter than the photograph already
       is. A window that frames the face by itself writes a scale of its own
       and is not bound by the slider: a small head in a big photograph comes
       out at six or ten. Clamping that to five on the first graze of a
       second finger would shrink the head for good, since the slider cannot
       reach back up past five either. */
    var top = Math.max(MAX_SCALE, was), floor = Math.min(MIN_SCALE, was);
    state.scale = Math.min(top, Math.max(floor, was * (g.span / pinch.span)));
    /* Taken from what the scale really became and not from what the fingers
       asked for, so at either end of the range the picture stops growing
       instead of quietly sliding out from under the hand. */
    var grew = state.scale / was;

    var turn = g.deg - pinch.deg;
    // atan2 jumps by a full turn as the fingers pass straight up.
    if (turn > 180) turn -= 360; else if (turn < -180) turn += 360;
    if (!pinch.twisted) {
      if (Math.abs(turn) < TWIST_DEAD) {
        turn = 0;
      } else {
        pinch.twisted = true;
        turn -= turn > 0 ? TWIST_DEAD : -TWIST_DEAD;
      }
    }
    if (turn) state.rotate = wrapDeg((state.rotate || 0) + turn);

    // The picture goes where the two hands go.
    var before = toMockupCoords(pinch.x, pinch.y);
    if (before) {
      state.panX = (state.panX || 0) + (here.x - before.x) / area.w;
      state.panY = (state.panY || 0) + (here.y - before.y) / area.h;
    }

    /* And grows about the point between the fingers, so whatever he is
       holding stays between them instead of drifting towards the middle of
       the window. The photograph's centre sits at pan × the window's own
       size away from that window's centre, so the line from the fingers to
       that centre is scaled and turned, and the centre is put back where
       that line now ends. */
    var wcx = area.x + area.w / 2, wcy = area.y + area.h / 2;
    var vx = wcx + (state.panX || 0) * area.w - here.x;
    var vy = wcy + (state.panY || 0) * area.h - here.y;
    var rad = turn * Math.PI / 180, sin = Math.sin(rad), cos = Math.cos(rad);
    state.panX = (here.x + (vx * cos - vy * sin) * grew - wcx) / area.w;
    state.panY = (here.y + (vx * sin + vy * cos) * grew - wcy) / area.h;

    state.framed = true;
    pinch.span = g.span;
    pinch.x = g.x;
    pinch.y = g.y;
    // Held at the angle the gesture began at until the dead angle is broken.
    if (pinch.twisted) pinch.deg = g.deg;

    showSliders(pinch.slot);
    draw();
  }

  /** Kept inside the turn slider's own -180..180. */
  function wrapDeg(deg){
    deg = (deg + 180) % 360;
    if (deg < 0) deg += 360;

    return deg - 180;
  }

  /* The two sliders are the same two numbers written down. They have to
     follow the fingers, or the next touch of one of them sends the picture
     back to whatever it was showing before the pinch. */
  function showSliders(i){
    var tools = toolsOf(i) || document.querySelector('.slot-block[data-slot="' + i + '"]');
    if (!tools) return;
    var zoom = tools.querySelector('.zoom-range');
    if (zoom) zoom.value = Math.round((photos[i].scale || 1) * 100);
    var rot = tools.querySelector('.rotate-range');
    if (rot) rot.value = Math.round(photos[i].rotate || 0);
  }

  /* A finger never slides anything on its own — but a telephone still
     fires a mousedown of its own after a tap that nothing refused, and a
     single finger is now refused by nobody. Left alone, that courtesy
     click would start the very slide two fingers were brought in to
     replace. A real mouse on a touchscreen laptop is back a moment later. */
  var lastFinger = 0;

  function fromFinger(){
    var since = Date.now() - lastFinger;

    /* A clock just put back — an hour in autumn, a few seconds of
       correction on waking — makes this negative, and without the floor
       the mouse would be refused for as long as the step lasted. */
    return since >= 0 && since < 700;
  }

  /* None of the three while two fingers are down. A street map held by two
     fingers is pushed through dragMap, the very state a mouse drag uses:
     on a laptop whose screen is also a touchpad, a cursor merely nudged
     would make the pointer's own position the push and jerk the printed
     place across town, and a button released would send that push off and
     leave the fingers pushing nothing at all. */
  canvas.addEventListener('mousedown', function(e){
    if (pinch || fromFinger()) return;
    if (startDrag(e.clientX, e.clientY)) e.preventDefault();
  });
  window.addEventListener('mousemove', function(e){ if (pinch) return; moveDrag(e.clientX, e.clientY); });
  window.addEventListener('mouseup', function(){ if (pinch) return; endDrag(); });

  canvas.addEventListener('touchstart', function(e){
    lastFinger = Date.now();
    // The second finger arrives in its own touchstart, mid-gesture.
    var down = onCanvas(e);
    if (down.length >= 2) {
      if (pinch) { regrip(down); e.preventDefault(); return; }
      if (startPinch(down)) { e.preventDefault(); return; }
      /* Two fingers on something nothing can be done with — an empty
         window, the chocolate, the table beside the box. Anything a mouse
         had begun is finished properly and the gesture is left to the
         browser, which is how the customer magnifies the design to look
         at it. */
      endDrag();
    }
    /* One finger belongs to the page. He scrolls past the preview with a
       thumb across the box and the photograph stays where he put it; to
       move or resize it he uses two, over the window he means. */
  }, { passive: false });

  canvas.addEventListener('touchmove', function(e){
    lastFinger = Date.now();
    var down = onCanvas(e);
    if (pinch && down.length >= 2) {
      movePinch(down);
      e.preventDefault();
    }
    // One finger scrolls the page, and nothing here stands in its way.
  }, { passive: false });

  canvas.addEventListener('touchend', function(e){ lastFinger = Date.now(); letGo(onCanvas(e)); });
  /* iOS takes the touch away for a call or the notification shade; without
     this the next swipe pans the photo instead of the page, by the whole
     stale distance at once. */
  canvas.addEventListener('touchcancel', function(e){ lastFinger = Date.now(); letGo(onCanvas(e)); });

  function letGo(left){
    if (pinch) {
      /* A third finger of the holding hand brushed the box and has lifted
         again. Two are still pinching, so the gesture carries on with the
         two that are left rather than dying with no way back. */
      if (left.length >= 2) { regrip(left); return; }
      pinch = null;
    }
    /* Down to one finger, or none. The finger left behind inherits
       nothing: one of them moves the page, never the box. endDrag is what
       sends a finished map push off to the map service. */
    endDrag();
  }

  /* Safari on the iPhone zooms the whole page on a pinch, and will do it
     over the top of the touch events above. These three are its own, and
     refusing them is what actually keeps the page still — but only while a
     pinch of ours is running, so that elsewhere on the box the customer can
     still magnify the design. */
  ['gesturestart', 'gesturechange', 'gestureend'].forEach(function(name){
    canvas.addEventListener(name, function(e){ if (pinch) e.preventDefault(); }, { passive: false });
  });
})();

/* Brand chips: one brand's bars at a time. */
(function(){
  var block = document.getElementById('choc-block');
  if (!block) return;
  var chips = block.querySelectorAll('.choc-brand');
  var groups = block.querySelectorAll('.choc-group');
  var radios = block.querySelectorAll('input[name="chocolate_id"]');
  var error = document.getElementById('choc-error');
  function show(brand){
    chips.forEach(function(c){ var on = c.dataset.brand === brand; c.classList.toggle('active', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    groups.forEach(function(g){
      g.hidden = g.dataset.brand !== brand;
      if (g.hidden) g.classList.remove('open');     // the next brand starts folded again
    });
  }
  chips.forEach(function(c){ c.addEventListener('click', function(){ show(c.dataset.brand); }); });

  /* Thirty brands held half the page. Eight stay out, the rest open from
     the button under them — and stay open, because somebody who asked for
     the whole list is looking through it. */
  var moreBrands = document.getElementById('brand-more');
  if (moreBrands) {
    moreBrands.addEventListener('click', function(){
      var open = moreBrands.getAttribute('aria-expanded') === 'true';
      moreBrands.setAttribute('aria-expanded', open ? 'false' : 'true');
      block.querySelector('.choc-brands').classList.toggle('is-folded', open);
      if (open) moreBrands.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  }
  block.querySelectorAll('.choc-more').forEach(function(btn){
    btn.addEventListener('click', function(){
      var group = btn.closest('.choc-group');
      group.classList.toggle('open');
      if (!group.classList.contains('open')) group.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  });
  radios.forEach(function(r){
    r.addEventListener('change', function(){
      chips.forEach(function(c){ c.classList.toggle('has-pick', c.dataset.brand === r.dataset.brand); });
      error.hidden = true;
    });
  });

  // No bar chosen: say so here rather than let the browser point at a bar hidden under another brand.
  document.getElementById('customize-form').addEventListener('submit', function(e){
    if (block.querySelector('input[name="chocolate_id"]:checked')) return;
    e.preventDefault();
    error.hidden = false;
    block.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });

})();

/* Gift wrap: the picked paper, shown on a box of its own under the swatches. */
(function(){
  var preview = document.getElementById('wrap-preview');
  if (!preview) return;
  var box = preview.querySelector('.gift');
  var name = document.getElementById('wrap-preview-name');
  function show(r){
    if (!r || !r.value) { preview.hidden = true; return; }
    preview.hidden = false;
    var price = '+' + r.dataset.price.replace(/\.00$/, '') + ' ₼';
    name.innerHTML = '';
    name.appendChild(document.createTextNode(r.dataset.name + ' · ' + price));
    var hint = document.createElement('small');
    hint.textContent = @json(__('Hər tərəfdən baxmaq üçün klikləyin'));
    name.appendChild(hint);
    /* the viewer reads the wrap from here */
    ['pattern', 'ribbon', 'color', 'scale'].forEach(function(k){ box.dataset[k] = r.dataset[k]; });
    preview.dataset.name = r.dataset.name;
    preview.dataset.price = price;
    NefisGift.paint(box, { pattern: r.dataset.pattern, ribbon: r.dataset.ribbon, color: r.dataset.color, scale: parseFloat(r.dataset.scale) || 0.5 });
  }
  /* The row above the papers says what is chosen right now. */
  var chosen = document.getElementById('wrap-chosen');
  var chosenPrice = document.getElementById('wrap-chosen-price');
  var sheet = document.querySelector('.wrap-open');
  function label(r){
    if (!chosen) return;
    var none = !r || !r.value;
    chosen.textContent = none ? @json(__('Qablaşdırmasız')) : r.dataset.name;
    chosenPrice.textContent = none ? '' : '+' + r.dataset.price.replace(/\.00$/, '') + ' ₼';
  }
  document.querySelectorAll('input[name="wrapping_id"]').forEach(function(r){
    r.addEventListener('change', function(){ if (r.checked) { show(r); label(r); } });
  });
  var picked = document.querySelector('input[name="wrapping_id"]:checked');
  show(picked);
  label(picked);
})();

/* "Nümunəyə bax": the window with the sketches of a good and a bad shot. */
(function(){
  var modal = document.getElementById('photo-guide-modal');
  if (!modal) return;
  var last = null;
  function open(btn){ last = btn; modal.hidden = false; document.body.style.overflow = 'hidden'; }
  function close(){ modal.hidden = true; document.body.style.overflow = ''; if (last) last.focus(); }

  document.querySelectorAll('[data-photo-guide]').forEach(function(btn){
    btn.addEventListener('click', function(){ open(btn); });
  });
  document.getElementById('photo-guide-close').addEventListener('click', close);
  modal.addEventListener('click', function(e){ if (e.target === modal) close(); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && !modal.hidden) close(); });
})();

/* The Polaroid letter: switched on, its fields open and the Polaroid follows them. */
(function(){
  var on = document.getElementById('letter-on');
  if (!on) return;
  var fields = document.getElementById('letter-fields');
  var file = document.getElementById('letter-photo');
  var name = document.getElementById('letter-photo-name');
  NefisPolaroid.bind(document.getElementById('letter-preview'), file, document.getElementById('letter-text'));
  on.addEventListener('change', function(){ fields.hidden = !on.checked; });
  file.addEventListener('change', function(){
    var f = file.files && file.files[0];
    name.textContent = f ? '📷 ' + f.name : '📷 ' + @json(__('Şəkil (istəyə görə)'));
  });

  /* The shop refuses a letter with neither words nor a picture, and a refusal
     that travels to the server and back cannot put the customer's files into
     the form again — his photo and his video are gone and he uploads them
     twice. So the same rule is kept here, before anything is sent, and before
     the live photo below spends several seconds preparing a target for
     nothing: it stands down when the form is already refused. */
  var text = document.getElementById('letter-text');
  var addHint = document.getElementById('add-hint');
  document.getElementById('customize-form').addEventListener('submit', function(e){
    if (e.defaultPrevented || ! on.checked) return;
    var hasText = text && text.value.trim() !== '';
    var hasPhoto = file && file.files && file.files.length > 0;
    if (hasText || hasPhoto) return;

    e.preventDefault();
    if (addHint) {
      addHint.hidden = false;
      addHint.classList.add('bad');
      addHint.textContent = @json(__('Məktub üçün şəkil və ya mətn əlavə edin, ya da məktubu söndürün.'));
    }
    (fields || on).scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
})();

/* The live photo: switched on, the video field opens. On sending, the box's
   design is drawn, prepared for the camera and sent along with the video. */
(function(){
  var on = document.getElementById('ar-on');
  if (!on) return;
  var MAX = {{ \App\Support\LiveMaterials::videoMb() }} * 1024 * 1024;
  var form = document.getElementById('customize-form');
  var fields = document.getElementById('ar-fields');
  var file = document.getElementById('ar-video');
  var name = document.getElementById('ar-video-name');
  var photo = document.getElementById('ar-photo');
  var mind = document.getElementById('ar-mind');
  var btn = document.getElementById('add-to-cart-btn');
  var label = name.textContent;
  function toggle(){
    fields.hidden = !on.checked;
    file.required = on.checked;
    if (on.checked) NefisLive.preload().catch(function(){});
  }
  on.addEventListener('change', toggle);
  toggle();
  file.addEventListener('change', function(){
    var f = file.files && file.files[0];
    name.textContent = f ? '🎬 ' + f.name + (f.size > MAX ? ', ' + @json(__(':mb MB-dan böyükdür!', ['mb' => \App\Support\LiveMaterials::videoMb()])) : '') : label;
  });

  /* Coming back with the browser's own back button restores this page as it
     was left: the button still disabled, still reading "Göndərilir…", and the
     flag still saying the live photo was already prepared — so the next send
     would carry the PREVIOUS design's picture and target. Put it all back. */
  var sendLabel = btn.textContent;
  window.addEventListener('pageshow', function(e){
    if (! e.persisted) return;
    delete form.dataset.live;
    btn.disabled = false;
    btn.textContent = sendLabel;
  });

  form.addEventListener('submit', function(e){
    if (e.defaultPrevented || !on.checked || form.dataset.live) return;
    var f = file.files && file.files[0];
    if (f && f.size > MAX) { e.preventDefault(); file.focus(); name.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    e.preventDefault();
    var text = btn.textContent;
    btn.disabled = true;
    btn.textContent = @json(__('Canlı şəkil hazırlanır…'));
    var go = function(){ form.dataset.live = '1'; btn.textContent = @json(__('Göndərilir…')); form.submit(); };
    var design;
    try { design = window.nefisDesign(); } catch (err) { go(); return; }
    NefisLive.toBlob(NefisLive.flatten(design, 2000), 'image/jpeg', 0.9)
      .then(function(b){ NefisLive.attach(photo, b, 'design.jpg'); })
      .then(function(){ return NefisLive.compile(design, function(p){ btn.textContent = @json(__('Canlı şəkil hazırlanır…')) + ' ' + p + '%'; }); })
      .then(function(blob){ NefisLive.attach(mind, blob, 'target.mind'); })
      /* Whatever this browser could not do, the shop does by hand. */
      .then(go, go);
  });
})();

/* The night the customer names: date, hour and place, straight into the
   preview. The hidden fields carry the same numbers to the shop. */
(function(){
  var block = document.getElementById('sky-block');
  if (!block || !window.nefisSky) return;
  var dateEl = document.getElementById('star-date');
  var timeEl = document.getElementById('star-time');
  var cityEl = document.getElementById('star-city');
  var ownWrap = document.getElementById('sky-own');
  var ownEl = document.getElementById('star-own');
  var latEl = document.getElementById('star-lat');
  var lonEl = document.getElementById('star-lon');
  var placeEl = document.getElementById('star-place');
  var out = document.getElementById('sky-coords');

  function apply(){
    var lat, lon, place;
    if (cityEl.value === 'other') {
      var parts = String(ownEl.value || '').split(/[,;\s]+/).filter(Boolean);
      lat = parseFloat(parts[0]);
      lon = parseFloat(parts[1]);
      place = '';
      if (!isFinite(lat) || !isFinite(lon) || Math.abs(lat) > 90 || Math.abs(lon) > 180) return;
    } else {
      var pair = cityEl.value.split(',');
      lat = parseFloat(pair[0]);
      lon = parseFloat(pair[1]);
      place = cityEl.options[cityEl.selectedIndex].textContent.trim();
    }
    latEl.value = lat;
    lonEl.value = lon;
    placeEl.value = place;
    /* Inside the country the clock is +4 all year; elsewhere the longitude is
       the honest guess. The same rule runs on the server. */
    var tz = (Math.abs(lon - 49) < 8 && Math.abs(lat - 40) < 4) ? 4 : Math.round(lon / 15);
    window.nefisSky({ date: dateEl.value, time: timeEl.value || '21:00', lat: lat, lon: lon, tz: tz, place: place });
    if (out && window.NefisStarMap) out.textContent = window.NefisStarMap.coordinates(lat, lon);
  }

  cityEl.addEventListener('change', function(){
    ownWrap.hidden = cityEl.value !== 'other';
    apply();
  });
  [dateEl, timeEl, ownEl].forEach(function(el){
    el.addEventListener('input', apply);
    el.addEventListener('change', apply);
  });
  apply();
})();

/* The place the customer names. He types, the shop answers with what it
   found, and the streets around whatever he picks go onto the box. */
(function(){
  var block = document.getElementById('map-block');
  if (!block || !window.nefisMap) return;

  var search = document.getElementById('map-search');
  var hits = document.getElementById('map-hits');
  var chosen = document.getElementById('map-chosen');
  var latEl = document.getElementById('map-lat');
  var lonEl = document.getElementById('map-lon');
  // The visible box is the field: `pick()` and `push()` both read it.
  var placeEl = search;
  var zoomEl = document.getElementById('map-zoom');
  var dateEl = document.getElementById('map-date');
  var timeEl = document.getElementById('map-time');
  var withTimeEl = block.querySelector('[name="map_with_time"]');
  var pinEl = block.querySelector('[data-map-switch="pin"]');
  var markEls = Array.prototype.slice.call(block.querySelectorAll('[data-map-mark]'));

  var waiting = null;
  var lastAsked = '';

  function show(list){
    hits.innerHTML = '';
    if (!list.length) { hits.hidden = true; return; }
    list.forEach(function(hit){
      var li = document.createElement('li');
      li.textContent = hit.name;
      li.addEventListener('click', function(){ pick(hit); });
      hits.appendChild(li);
    });
    hits.hidden = false;
  }

  function pick(hit){
    hits.hidden = true;
    search.value = hit.name;
    latEl.value = hit.lat;
    lonEl.value = hit.lon;
    placeEl.value = hit.name;
    var pen = window.NefisStarMap || window.NefisStreetMap;
    if (chosen && pen) {
      chosen.textContent = pen.coordinates(hit.lat, hit.lon);
    }
    push();
  }

  function push(){
    window.nefisMap({
      lat: latEl.value === '' ? null : parseFloat(latEl.value),
      lon: lonEl.value === '' ? null : parseFloat(lonEl.value),
      place: placeEl.value,
      zoom: zoomEl ? +zoomEl.value : undefined,
      pin: pinEl ? pinEl.checked : undefined,
      marker: (markEls.filter(function(e){ return e.checked; })[0] || {}).value,
      date: dateEl && dateEl.value ? dateEl.value : null,
      time: timeEl ? timeEl.value : '',
      withTime: withTimeEl ? withTimeEl.checked : false
    });
  }

  function ask(){
    var text = search.value.trim();
    if (text.length < 2 || text === lastAsked) return;
    lastAsked = text;
    fetch('{{ route('place.search') }}?q=' + encodeURIComponent(text), { headers: { 'Accept': 'application/json' } })
      .then(function(r){ return r.ok ? r.json() : { results: [] }; })
      .then(function(d){ show(d.results || []); })
      .catch(function(){ hits.hidden = true; });
  }

  search.addEventListener('input', function(){
    clearTimeout(waiting);
    waiting = setTimeout(ask, 350);
  });
  search.addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(waiting); ask(); }
  });
  document.addEventListener('click', function(e){
    if (!block.contains(e.target)) hits.hidden = true;
  });

  [zoomEl, dateEl, timeEl, withTimeEl, pinEl].concat(markEls).forEach(function(el){
    if (!el) return;
    el.addEventListener('input', push);
    el.addEventListener('change', push);
  });

  /* The box itself is the frame: when the finger lets go of the map, the
     drawing closure says where it ended up and the fields follow. */
  window.nefisMapMoved = function(lat, lon){
    latEl.value = lat;
    lonEl.value = lon;
    var pen = window.NefisStarMap || window.NefisStreetMap;
    if (chosen && pen) chosen.textContent = pen.coordinates(lat, lon);
    push();
  };

  /* A page that came back with its answers still filled in draws them. */
  if (latEl.value !== '') push();
})();

/* The running price: the box, the chosen bar, times how many. */
(function(){
  var sum = document.getElementById('price-sum');
  if (!sum) return;
  var qty = document.getElementById('quantity');
  var chocOut = document.getElementById('sum-choc');
  var chocName = document.getElementById('sum-choc-name');
  var totalOut = document.getElementById('sum-total');
  var box = parseFloat(sum.dataset.box) || 0;
  function fmt(v){ v = Math.round(v * 100) / 100; return (v % 1 === 0 ? v.toFixed(0) : v.toFixed(2)) + ' ₼'; }
  function update(){
    var picked = document.querySelector('input[name="chocolate_id"]:checked');
    var choc = picked ? parseFloat(picked.dataset.price) || 0 : 0;
    var wrapPick = document.querySelector('input[name="wrapping_id"]:checked');
    var wrap = wrapPick && wrapPick.value ? parseFloat(wrapPick.dataset.price) || 0 : 0;
    var wrapRow = document.getElementById('sum-wrap-row');
    if (wrapRow) {
      wrapRow.hidden = !(wrapPick && wrapPick.value);
      document.getElementById('sum-wrap-name').textContent = wrapPick && wrapPick.value ? @json(__('Qablaşdırma')) + ': ' + wrapPick.dataset.name : 'Qablaşdırma';
      document.getElementById('sum-wrap').textContent = fmt(wrap);
    }
    var n = Math.max(1, parseInt(qty.value, 10) || 1);
    if (chocOut) chocOut.textContent = picked ? fmt(choc) : @json(__('seçilməyib'));
    if (chocName) chocName.textContent = picked ? picked.dataset.name : @json(__('Şokolad'));
    var letterOn = document.getElementById('letter-on');
    var letterRow = document.getElementById('sum-letter-row');
    var letter = letterOn && letterOn.checked && letterRow ? parseFloat(letterRow.dataset.price) || 0 : 0;
    if (letterRow) letterRow.hidden = !(letterOn && letterOn.checked);
    var arOn = document.getElementById('ar-on');
    var arRow = document.getElementById('sum-ar-row');
    var ar = arOn && arOn.checked && arRow ? parseFloat(arRow.dataset.price) || 0 : 0;
    if (arRow) arRow.hidden = !(arOn && arOn.checked);
    var rushOn = document.getElementById('rush');
    var rushRow = document.getElementById('sum-rush-row');
    /* The hurry is for the whole order, so it is added once, not per box. */
    var rush = rushOn && rushOn.checked && rushRow ? parseFloat(rushRow.dataset.price) || 0 : 0;
    if (rushRow) rushRow.hidden = !(rushOn && rushOn.checked);
    /* A package is one price for the lot; the parts are shown above as
       what is in the box, not as a sum to be added up again. */
    var paket = parseFloat(sum.dataset.bundle) || 0;
    var each = paket > 0 ? paket : (box + choc + wrap + letter + ar);
    var all = each * n + rush;
    totalOut.textContent = all > 0 ? fmt(all) + (n > 1 ? ' (' + n + ' × ' + fmt(each) + (rush ? ' + ' + fmt(rush) : '') + ')' : '') : '—';
    // The bar at the bottom of the phone carries the same figure.
    var barTotal = document.getElementById('buy-bar-total');
    if (barTotal) barTotal.textContent = all > 0 ? fmt(all) : '—';
  }
  document.querySelectorAll('input[name="chocolate_id"], input[name="wrapping_id"], #letter-on, #ar-on, #rush').forEach(function(r){ r.addEventListener('change', update); });
  qty.addEventListener('input', update);
  update();

  /* The bar shows itself once the real button has gone off the bottom of
     the screen, and hides again when it comes back — so there is never a
     moment with two buttons saying the same thing.

     Driven by the scroll position and nothing else. It was an
     IntersectionObserver watching the real button, plus a MutationObserver
     mirroring its disabled state; on iOS showing a fixed bar moves the
     visual viewport (the browser's own chrome slides), which re-fires the
     observer, which toggles the bar again — a loop with no exit, and Safari
     answers that by killing the tab. One rAF-throttled read, one write only
     when the answer has actually changed, and nothing the bar does can feed
     back into the decision. */
  (function(){
    var bar = document.getElementById('buy-bar');
    var real = document.getElementById('add-to-cart-btn');
    var barBtn = document.getElementById('buy-bar-btn');
    if (!bar || !real || !barBtn) return;

    var showing = null;
    var ticking = false;

    function look(){
      ticking = false;
      // Past the preview, and the real button not yet in view.
      var box = real.getBoundingClientRect();
      var want = window.scrollY > 320 && box.top > window.innerHeight;

      if (want !== showing) {
        showing = want;
        bar.hidden = ! want;
        document.body.classList.toggle('has-buy-bar', want);
      }
      if (barBtn.disabled !== real.disabled) barBtn.disabled = real.disabled;
    }

    function ask(){
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(look);
    }

    window.addEventListener('scroll', ask, { passive: true });
    window.addEventListener('resize', ask, { passive: true });
    /* The button opens and shuts as the photograph arrives; the same tick
       carries that across without watching the element itself. Looked up
       here rather than borrowed: the page's `customizeForm` belongs to
       another block, and reaching for it from this one throws. */
    var theForm = document.getElementById('customize-form');
    if (theForm) {
      theForm.addEventListener('change', ask);
      theForm.addEventListener('input', ask);
    }
    ask();
  })();
})();
</script>
@endsection
