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
  .wrap{ max-width:72rem; }
  .layout{ display:flex; gap:1.5rem; align-items:flex-start; flex-wrap:wrap; }
  .layout canvas{ cursor:default; touch-action:none; }
  .layout canvas.grab{ cursor:grab; }
  .layout canvas.grabbing{ cursor:grabbing; }
  .tools{ flex:1 1 20rem; min-width:18rem; display:flex; flex-direction:column; gap:.9rem; }
  .tools h2{ font-size:1rem; margin:0; }
  .tools .hint{ color:#8d94a6; font-size:.82rem; margin:0; }
  .slot{ background:#1d2028; border:1px solid #2c303b; border-radius:.6rem; padding:.75rem .85rem; }
  .slot.on{ border-color:#e8792b; }
  .slot-head{ display:flex; justify-content:space-between; align-items:center; gap:.5rem; margin-bottom:.5rem; font-weight:600; font-size:.9rem; }
  .slot textarea{ width:100%; box-sizing:border-box; background:#12141a; color:#e8eaf0; border:1px solid #333846; border-radius:.4rem;
                  padding:.45rem .55rem; font:inherit; resize:vertical; min-height:2.4rem; }
  .row{ display:grid; grid-template-columns:5.5rem 1fr 3.6rem; gap:.5rem; align-items:center; margin-top:.45rem; font-size:.82rem; color:#aab0bf; }
  .row input[type=range]{ width:100%; accent-color:#e8792b; }
  .row output{ text-align:right; font-variant-numeric:tabular-nums; color:#e8eaf0; }
  .nudge{ display:flex; flex-wrap:wrap; gap:.35rem; margin-top:.55rem; }
  .sm{ background:transparent; color:#e8eaf0; border:1px solid #3a3f4c; border-radius:.4rem; padding:.3rem .55rem; font:inherit; font-size:.8rem; cursor:pointer; }
  .sm:hover{ border-color:#e8792b; color:#f3a463; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Hazır qapaq — sifariş #{{ $item->order_id }}</h1>
  <p class="facts"><b>{{ $item->title() }}</b> · {{ $view['tw'] }} × {{ $view['th'] }} px</p>
  <div class="layout">
    <div>
      <canvas id="cover" width="{{ max(1, (int) $view['tw']) }}" height="{{ max(1, (int) $view['th']) }}"></canvas>
      <button type="button" class="btn" id="save" disabled>Hazırlanır…</button>
    </div>
    <div class="tools" id="tools" hidden>
      <h2>Yazıları düzəlt</h2>
      <p class="hint">Yazını şəklin üstündə siçanla sürüşdürə, ya da aşağıdakı düymələrlə yerini, ölçüsünü dəyişə bilərsiniz.
        Dəyişikliklər yalnız yüklənən fayla düşür — sifariş və dizayn dəyişmir.</p>
      <div id="slots"></div>
    </div>
  </div>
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

  /* The owner's touches before downloading: per caption, a shift, a size,
     the line spacing and the words themselves. Kept on this page only. */
  var ADJ = (V.texts || []).map(function(){ return { dx: 0, dy: 0, size: 100, lh: 100 }; });
  var ORIG = TEXTS.slice();
  var active = -1;

  function slotFor(t, i){
    var a = ADJ[i] || { dx: 0, dy: 0, size: 100, lh: 100 };
    var o = Object.assign({}, t);
    o.x = t.x + a.dx;
    o.y = t.y + a.dy;
    o.fontSize = Math.max(4, t.fontSize * a.size / 100);
    o.maxWidth = t.maxWidth * a.size / 100;
    o.lineHeight = (t.lineHeight || 120) * a.lh / 100;
    return o;
  }

  var boxes = [];
  function drawText(t, i){
    var text = TEXTS[i];
    boxes[i] = null;
    if (!t || !text) return;
    var o = slotFor(t, i);
    var lay = NefisBox.drawText(ctx, text, o);
    if (!lay) return;
    var sx = (o.scaleX || 100) / 100, sy = (o.scaleY || 100) / 100;
    var w = lay.width * sx, h = lay.height * sy;
    var left = o.align === 'left' ? o.x : (o.align === 'right' ? o.x - w : o.x - w / 2);
    boxes[i] = { x: left, y: o.y - h / 2, w: w, h: h };
  }

  function outline(){
    var b = boxes[active];
    if (!b) return;
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.strokeStyle = '#e8792b';
    ctx.lineWidth = Math.max(2, canvas.width / 400);
    ctx.setLineDash([12, 8]);
    ctx.strokeRect(b.x - 8, b.y - 8, b.w + 16, b.h + 16);
    ctx.restore();
  }

  function layer(l){ NefisBox.drawLayer(ctx, images[l.url] || new Image(), l); }

  var clean = false;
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

    if (!clean) outline();
    save.disabled = mapPending;
    save.textContent = mapPending ? 'Xəritə gəlir…' : 'Qapağı yüklə (PNG, ' + V.tw + ' × ' + V.th + ')';
  }


  /* ---- the controls ---- */
  var slotsBox = document.getElementById('slots');
  var panels = [];
  function select(i){
    active = i;
    panels.forEach(function(p, k){ if (p) p.el.classList.toggle('on', k === i); });
    paint();
  }
  function row(label, min, max, step, get, set, unit){
    var r = document.createElement('label');
    r.className = 'row';
    r.innerHTML = '<span>' + label + '</span><input type="range"><output></output>';
    var input = r.querySelector('input'), out = r.querySelector('output');
    input.min = min; input.max = max; input.step = step;
    function show(){ input.value = get(); out.textContent = Math.round(get()) + unit; }
    input.addEventListener('input', function(){ set(+input.value); out.textContent = Math.round(+input.value) + unit; paint(); });
    show();
    return { el: r, show: show };
  }
  function button(label, fn){
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'sm'; b.textContent = label;
    b.addEventListener('click', fn);
    return b;
  }
  var reach = Math.round(Math.max(V.tw, V.th) / 2);
  (V.texts || []).forEach(function(t, i){
    if (!t || (!TEXTS[i] && !ORIG[i])) { panels[i] = null; return; }
    var a = ADJ[i];
    var el = document.createElement('div');
    el.className = 'slot';
    el.innerHTML = '<div class="slot-head"><span>Yazı ' + (i + 1) + '</span></div><textarea rows="2"></textarea>';
    var ta = el.querySelector('textarea');
    ta.value = TEXTS[i] || '';
    ta.addEventListener('input', function(){ TEXTS[i] = ta.value; paint(); });
    ta.addEventListener('focus', function(){ select(i); });
    el.addEventListener('pointerdown', function(){ if (active !== i) select(i); });
    var rows = [
      row('Sağa / sola', -reach, reach, 1, function(){ return a.dx; }, function(v){ a.dx = v; }, ' px'),
      row('Yuxarı / aşağı', -reach, reach, 1, function(){ return a.dy; }, function(v){ a.dy = v; }, ' px'),
      row('Ölçü', 40, 200, 1, function(){ return a.size; }, function(v){ a.size = v; }, '%'),
      row('Sətir arası', 50, 200, 1, function(){ return a.lh; }, function(v){ a.lh = v; }, '%')
    ];
    rows.forEach(function(r){ el.appendChild(r.el); });
    function refresh(){ rows.forEach(function(r){ r.show(); }); paint(); }
    var nudge = document.createElement('div');
    nudge.className = 'nudge';
    nudge.appendChild(button('← 1', function(){ a.dx -= 1; refresh(); }));
    nudge.appendChild(button('1 →', function(){ a.dx += 1; refresh(); }));
    nudge.appendChild(button('↑ 1', function(){ a.dy -= 1; refresh(); }));
    nudge.appendChild(button('1 ↓', function(){ a.dy += 1; refresh(); }));
    /* Centred on the box, whatever the designer's anchor was. */
    nudge.appendChild(button('⇔ Ortaya çək', function(){
      select(i);
      var b = boxes[i];
      if (b) a.dx += Math.round(V.tw / 2 - (b.x + b.w / 2));
      refresh();
    }));
    nudge.appendChild(button('Sıfırla', function(){
      a.dx = 0; a.dy = 0; a.size = 100; a.lh = 100;
      TEXTS[i] = ORIG[i]; ta.value = ORIG[i] || '';
      refresh();
    }));
    el.appendChild(nudge);
    slotsBox.appendChild(el);
    panels[i] = { el: el, refresh: refresh };
  });
  if (panels.some(Boolean)) document.getElementById('tools').hidden = false;

  /* Dragging a caption straight on the picture. */
  function point(e){
    var r = canvas.getBoundingClientRect();
    return { x: (e.clientX - r.left) * canvas.width / r.width, y: (e.clientY - r.top) * canvas.height / r.height };
  }
  function hit(p){
    for (var i = boxes.length - 1; i >= 0; i--) {
      var b = boxes[i];
      if (b && p.x >= b.x - 12 && p.x <= b.x + b.w + 12 && p.y >= b.y - 12 && p.y <= b.y + b.h + 12) return i;
    }
    return -1;
  }
  var drag = null;
  canvas.addEventListener('pointerdown', function(e){
    var p = point(e), i = hit(p);
    if (i < 0 || !panels[i]) return;
    select(i);
    drag = { i: i, x: p.x, y: p.y, dx: ADJ[i].dx, dy: ADJ[i].dy };
    canvas.setPointerCapture(e.pointerId);
    canvas.classList.add('grabbing');
    e.preventDefault();
  });
  canvas.addEventListener('pointermove', function(e){
    var p = point(e);
    if (!drag) { canvas.classList.toggle('grab', hit(p) >= 0); return; }
    ADJ[drag.i].dx = Math.round(drag.dx + p.x - drag.x);
    ADJ[drag.i].dy = Math.round(drag.dy + p.y - drag.y);
    panels[drag.i].refresh();
  });
  function drop(){ drag = null; canvas.classList.remove('grabbing'); }
  canvas.addEventListener('pointerup', drop);
  canvas.addEventListener('pointercancel', drop);
  /* Arrow keys move the chosen caption: one pixel, ten with Shift. */
  document.addEventListener('keydown', function(e){
    if (active < 0 || !panels[active] || /TEXTAREA|INPUT/.test(document.activeElement.tagName)) return;
    var step = e.shiftKey ? 10 : 1, a = ADJ[active];
    if (e.key === 'ArrowLeft') a.dx -= step;
    else if (e.key === 'ArrowRight') a.dx += step;
    else if (e.key === 'ArrowUp') a.dy -= step;
    else if (e.key === 'ArrowDown') a.dy += step;
    else return;
    e.preventDefault();
    panels[active].refresh();
  });

  Promise.all(wanted.map(function(u){ return load(u).then(function(img){ images[u] = img; }); }))
    .then(function(){ return Promise.all(fonts); })
    .then(function(){ return document.fonts && document.fonts.ready; })
    .then(paint, paint);

  save.addEventListener('click', function(){
    clean = true; paint(); clean = false;
    canvas.toBlob(function(b){
      paint();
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
