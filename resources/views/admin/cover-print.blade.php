<!doctype html>
<html lang="az">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Qapaq · sifariş #{{ $item->order_id }}</title>
<style>
  body{ margin:0; background:#15171d; color:#e8eaf0; font:15px/1.5 Inter, system-ui, sans-serif; padding:1.5rem; }
  .wrap{ max-width:56rem; margin:0 auto; }
  h1{ font-size:1.2rem; margin:0 0 .35rem; }
  .facts{ color:#aab0bf; font-size:.9rem; margin-bottom:1rem; }
  .facts b{ color:#e8eaf0; font-weight:600; }
  canvas{ width:auto; max-width:100%; max-height:75vh; height:auto; border-radius:.4rem; display:block;
          background:repeating-conic-gradient(#2a2d36 0 25%, #20232b 0 50%) 0 0/24px 24px; }
  .btn{ display:inline-block; margin-top:1rem; background:#e8792b; color:#fff; border:0; border-radius:.5rem;
        padding:.65rem 1.1rem; font:inherit; font-weight:600; cursor:pointer; }
  .btn[disabled]{ opacity:.5; cursor:default; }
  .note{ color:#8d94a6; font-size:.82rem; margin-top:.75rem; max-width:40rem; }
  .warn{ color:#f0a350; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Hazır qapaq — sifariş #{{ $item->order_id }}</h1>
  <p class="facts"><b>{{ $item->title() }}</b> · {{ $view['tw'] }} × {{ $view['th'] }} px</p>
  <canvas id="cover" width="{{ max(1, (int) $view['tw']) }}" height="{{ max(1, (int) $view['th']) }}"></canvas>
  <button type="button" class="btn" id="save" disabled>Hazırlanır…</button>
  @if($missing)
    <p class="note warn">Diqqət: müştərinin {{ $missing }} şəkli serverdə tapılmadı — qapaqda o pəncərə boş qalıb.</p>
  @endif
  <p class="note">Qapaq dizaynın bugünkü halından və müştərinin göndərdiklərindən (şəkillər, yaxınlaşdırma, yazılar) yığılır —
    müştərinin səhifədə gördüyü önizləmə ilə eyni qaydada. Şəkillər tam ölçüdəki fayllardan götürülür.
    Dizayn sifarişdən sonra dəyişdirilibsə, qapaq yeni dizaynla çıxacaq.</p>
</div>

<script src="{{ asset('js/box-render.js') }}?v={{ \App\Support\Assets::version('js/box-render.js') }}"></script>
@if($sky)
  <script src="{{ asset('js/star-data.js') }}?v={{ \App\Support\Assets::version('js/star-data.js') }}"></script>
  <script src="{{ asset('js/star-extra.js') }}?v={{ \App\Support\Assets::version('js/star-extra.js') }}"></script>
  <script src="{{ asset('js/star-map.js') }}?v={{ \App\Support\Assets::version('js/star-map.js') }}"></script>
@endif
@if($spot)
  <script src="{{ asset('js/street-map.js') }}?v={{ \App\Support\Assets::version('js/street-map.js') }}"></script>
@endif
<script>
(function(){
  'use strict';
  /* The flat design, exactly as the customer's page receives it. */
  var V = @json($view);
  var PHOTOS = @json($photos);
  var TEXTS = @json($texts);
  var SKY = @json($sky);
  var SPOT = @json($spot);
  var LANG = @json($lang);
  var NAME = 'qapaq-{{ $item->order_id }}-{{ $item->id }}.png';

  var canvas = document.getElementById('cover');
  var ctx = canvas.getContext('2d');
  var save = document.getElementById('save');

  function load(url){
    return new Promise(function(done){
      if (!url) { done(null); return; }
      var img = new Image();
      img.onload = function(){ done(img); };
      img.onerror = function(){ done(null); };
      img.src = url;
    });
  }

  /* Everything the drawing needs, fetched before the first stroke, so the
     file saved is never one with a layer still missing. */
  var images = {};
  var wanted = [];
  function want(url){
    if (url && !(url in images)) { images[url] = null; wanted.push(url); }
  }
  want(V.url); want(V.overlay);
  (V.stack || []).forEach(function(e){ if (e.kind === 'layer') want(e.layer.url); });
  ['below', 'above'].forEach(function(k){ ((V.layers || {})[k] || []).forEach(function(l){ want(l.url); }); });
  PHOTOS.forEach(function(p){ if (p) want(p.url); });

  var fonts = [];
  (V.texts || []).forEach(function(t){
    if (!t.fontFile || !t.fontFamily) return;
    try {
      fonts.push(new FontFace(t.fontFamily, 'url(' + t.fontFile + ')').load()
        .then(function(f){ document.fonts.add(f); }).catch(function(){}));
    } catch (e) {}
  });

  /* ---- the same drawing as the customer's page (products/customize) ---- */
  function coverScale(area, w, h){
    var r = area.rotation * Math.PI / 180, c = Math.abs(Math.cos(r)), s = Math.abs(Math.sin(r));
    return Math.max((area.w * c + area.h * s) / w, (area.w * s + area.h * c) / h);
  }

  function drawPhoto(area, p){
    var img = p && images[p.url];
    if (!img) return;
    var f = p.frame || {};
    var st = { scale: f.scale || 1, rotate: f.rotate || 0, flip: !!f.flip, panX: f.panX || 0, panY: f.panY || 0 };
    var rotRad = area.rotation * Math.PI / 180;
    var isEllipse = area.shape === 'ellipse';
    var photoRad = ((isEllipse ? 0 : area.rotation) + st.rotate) * Math.PI / 180;
    var fit = isEllipse ? coverScale(area, img.width, img.height) : Math.max(area.w / img.width, area.h / img.height);
    var s = fit * st.scale;

    ctx.save();
    ctx.translate(area.x + area.w / 2, area.y + area.h / 2);
    ctx.rotate(rotRad);
    ctx.beginPath();
    if (isEllipse) ctx.ellipse(0, 0, area.w / 2, area.h / 2, 0, 0, Math.PI * 2);
    else ctx.rect(-area.w / 2, -area.h / 2, area.w, area.h);
    ctx.clip();
    ctx.rotate(-rotRad);
    ctx.translate(st.panX * area.w, st.panY * area.h);
    ctx.rotate(photoRad);
    if (st.flip) ctx.scale(-1, 1);
    ctx.drawImage(img, -img.width * s / 2, -img.height * s / 2, img.width * s, img.height * s);
    ctx.restore();
  }

  function drawSky(area){
    if (!window.NefisStarMap || !SKY) return;
    var boxed = area.shape === 'full' || area.shape === 'rectangle';
    var d = boxed ? Math.max(area.w, area.h) : Math.min(area.w, area.h);
    ctx.save();
    ctx.translate(area.x + area.w / 2, area.y + area.h / 2);
    ctx.rotate(area.rotation * Math.PI / 180);
    window.NefisStarMap.draw(ctx, {
      date: SKY.date, time: SKY.time, tzOffset: SKY.tz == null ? 4 : SKY.tz, lat: +SKY.lat, lon: +SKY.lon,
      shape: area.shape === 'heart' ? 'heart' : (boxed ? area.shape : 'circle'),
      style: area.skyStyle || 'night', ring: area.skyRing,
      lines: SKY.lines !== false, labels: !!SKY.labels, milkyWay: !!SKY.milky, heart: !!SKY.heart,
      labelLang: LANG,
      size: d, radius: d / 2, cx: 0, cy: 0, page: false,
      box: { x: -area.w / 2, y: -area.h / 2, w: area.w, h: area.h }
    });
    ctx.restore();
  }

  var mapPending = !!SPOT;
  function drawMap(area){
    if (!window.NefisStreetMap || !SPOT) { mapPending = false; return; }
    var boxed = area.shape === 'full' || area.shape === 'rectangle' || area.shape === 'home';
    var d = boxed ? Math.max(area.w, area.h) : Math.min(area.w, area.h);
    ctx.save();
    ctx.translate(area.x + area.w / 2, area.y + area.h / 2);
    ctx.rotate(area.rotation * Math.PI / 180);
    window.NefisStreetMap.draw(ctx, {
      lat: +SPOT.lat, lon: +SPOT.lon, zoom: SPOT.zoom || area.mapZoom || 15,
      shape: area.shape === 'heart' ? 'heart' : (boxed ? area.shape : 'circle'),
      style: area.mapStyle || 'ink',
      marker: SPOT.marker || area.mapMarker || 'heart', pin: SPOT.pin !== false,
      size: d, radius: d / 2, cx: 0, cy: 0, page: false,
      box: { x: -area.w / 2, y: -area.h / 2, w: area.w, h: area.h },
      // The press wants every street: the biggest picture the service draws.
      quality: 2000,
      onReady: function(){ mapPending = false; paint(); }
    });
    ctx.restore();
  }

  function drawArea(area, i){
    if (!area) return;
    if (area.fill === 'sky') { drawSky(area); return; }
    if (area.fill === 'map') { drawMap(area); return; }
    drawPhoto(area, PHOTOS[i]);
  }

  function drawText(t, i){
    var text = TEXTS[i];
    if (t && text) NefisBox.drawText(ctx, text, t);
  }

  function layer(l){ NefisBox.drawLayer(ctx, images[l.url] || new Image(), l); }

  function paint(){
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    if (V.url && images[V.url]) ctx.drawImage(images[V.url], 0, 0, V.tw, V.th);

    if (V.stack && V.stack.length) {
      V.stack.forEach(function(e){
        if (e.kind === 'layer') { layer(e.layer); return; }
        if (e.kind === 'shape') { NefisBox.drawShape(ctx, e.shape); return; }
        if (e.kind === 'area') { drawArea(V.areas[e.i], e.i); return; }
        drawText(V.texts[e.i], e.i);
      });
    } else {
      ((V.layers || {}).below || []).forEach(layer);
      ((V.shapes || {}).below || []).forEach(function(s){ NefisBox.drawShape(ctx, s); });
      (V.areas || []).forEach(drawArea);
      ((V.shapes || {}).above || []).forEach(function(s){ NefisBox.drawShape(ctx, s); });
      ((V.layers || {}).above || []).forEach(layer);
      if (V.overlay && images[V.overlay]) ctx.drawImage(images[V.overlay], 0, 0, V.tw, V.th);
      (V.texts || []).forEach(drawText);
    }

    save.disabled = mapPending;
    save.textContent = mapPending ? 'Xəritə gəlir…' : 'Qapağı yüklə (PNG, ' + V.tw + ' × ' + V.th + ')';
  }

  Promise.all(wanted.map(function(u){ return load(u).then(function(img){ images[u] = img; }); }))
    .then(function(){ return Promise.all(fonts); })
    .then(function(){ return document.fonts && document.fonts.ready; })
    .then(paint, paint);

  save.addEventListener('click', function(){
    canvas.toBlob(function(b){
      if (!b) { alert('Faylı yaratmaq alınmadı.'); return; }
      var a = document.createElement('a');
      a.href = URL.createObjectURL(b);
      a.download = NAME;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(function(){ URL.revokeObjectURL(a.href); }, 5000);
    }, 'image/png');
  });
})();
</script>
</body>
</html>
