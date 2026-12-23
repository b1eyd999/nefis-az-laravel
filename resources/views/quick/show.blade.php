@extends('quick.layout')
@section('title', __('Tez sifariş'))
@section('langs', '1')
@section('style')
  .bar{ display:flex; gap:.35rem; margin:0 0 1.1rem; }
  .bar i{ flex:1; height:.3rem; border-radius:1rem; background:var(--cream-2); }
  .bar i.on{ background:var(--flame); }
  .f{ display:block; margin-top:1.1rem; }
  .f > span{ display:block; font-weight:600; margin-bottom:.35rem; }
  input[type=text], input[type=tel], textarea{ width:100%; font:inherit; color:inherit; background:var(--paper); border:1px solid rgba(58,38,23,.45);
    border-radius:.8rem; padding:.8rem .9rem; min-height:3.2rem; }
  textarea{ min-height:5.2rem; resize:vertical; display:block; }
  .bad{ border-color:var(--err) !important; }
  .err{ color:var(--err); font-weight:600; font-size:.95rem; margin-top:.35rem; }
  .keep{ border:0; background:none; font:inherit; font-size:.95rem; color:var(--flame); font-weight:600; text-decoration:underline; padding:.55rem 0; cursor:pointer; text-align:left; }
  .boxes{ display:grid; gap:.8rem; margin-top:1.1rem; }
  .box{ display:grid; grid-template-columns:7.5rem 1fr; gap:1rem; align-items:center; text-align:left; font:inherit; color:inherit; background:var(--paper);
    border:2px solid var(--line); border-radius:1.1rem; padding:.7rem; cursor:pointer; }
  .box img{ width:100%; aspect-ratio:4/5; object-fit:cover; border-radius:.7rem; display:block; background:var(--cream-2); }
  .box b{ display:block; line-height:1.25; }
  .box .p{ display:block; font-size:1.3rem; font-weight:700; margin-top:.3rem; }
  .box small{ display:block; color:var(--soft); font-size:.85rem; line-height:1.35; margin-top:.25rem; }
  .box.on, .choice.on, .wrap.on{ border-color:var(--flame); }
  .stage{ margin-top:1rem; text-align:center; }
  .stage canvas{ max-width:100%; max-height:48vh; border-radius:.6rem; box-shadow:0 14px 30px -16px rgba(58,38,23,.5); }
  .stage canvas.move{ touch-action:none; cursor:grab; }
  .pick{ display:flex; align-items:center; justify-content:center; min-height:3.2rem; margin-top:.8rem; border:2px dashed var(--flame); border-radius:.9rem; padding:.7rem; font-weight:700; color:var(--flame); cursor:pointer; background:var(--paper); }
  .pick input{ position:absolute; opacity:0; width:1px; height:1px; }
  .pick:focus-within{ outline:3px solid #F59F5A; outline-offset:2px; }
  .zoom{ display:flex; align-items:center; gap:.8rem; margin-top:.6rem; }
  .zoom input{ flex:1; accent-color:var(--flame); min-height:2.5rem; }
  .hint{ color:var(--soft); font-size:.95rem; margin-top:.5rem; }
  .two{ display:grid; grid-template-columns:1fr 1fr; gap:.7rem; margin-top:1.1rem; }
  .choice{ font:inherit; font-weight:700; color:inherit; background:var(--paper); border:2px solid var(--line); border-radius:.9rem; min-height:3.6rem; padding:.5rem; cursor:pointer; }
  .wraps{ display:grid; grid-template-columns:repeat(3, 1fr); gap:.6rem; margin-top:1rem; }
  .wrap{ display:flex; flex-direction:column; justify-content:flex-start; font:inherit; color:inherit; text-align:left; background:var(--paper); border:2px solid var(--line); border-radius:.9rem; padding:.35rem; cursor:pointer; }
  .wrap i{ display:block; width:100%; aspect-ratio:1; border-radius:.6rem; background-size:cover; background-color:var(--cream-2); }
  .wrap span{ display:block; font-size:.82rem; line-height:1.25; margin:.35rem .15rem .1rem; overflow-wrap:anywhere; }
  .wrap b{ font-size:.92rem; margin:0 .15rem; }
  .foot{ position:fixed; left:0; right:0; bottom:0; background:var(--paper); border-top:1px solid var(--line); padding:.7rem 1.1rem calc(.7rem + env(safe-area-inset-bottom)); }
  .foot > div{ max-width:34rem; margin:0 auto; }
  .total{ display:flex; justify-content:space-between; align-items:baseline; gap:1rem; margin-bottom:.55rem; }
  .total span{ font-size:.88rem; color:var(--soft); line-height:1.3; }
  .total b{ font-size:1.3rem; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .go{ display:flex; gap:.6rem; }
  .back{ flex:0 0 auto; font:inherit; font-weight:600; color:inherit; background:none; border:1px solid rgba(58,38,23,.4); border-radius:.9rem; padding:0 1.1rem; cursor:pointer; }
@endsection

@section('content')
@if($boxes->isEmpty())
  <h1>{{ __('Hazırda bu səhifədə sifariş qəbul olunmur') }}</h1>
  <p class="lead">{{ __('Bizə WhatsApp-da yazın, kömək edək.') }}</p>
  @if(\App\Support\Contact::has())
    <p style="margin-top:1.25rem"><a class="btn wa" href="{{ \App\Support\Contact::whatsapp() }}" rel="noopener">WhatsApp</a></p>
  @endif
@else
<div class="bar" id="bar" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
<form id="form" novalidate>
  <section data-step="0">
    <h1>{{ __('Əvvəlcə özünüzü tanıdın') }}</h1>
    <p class="lead">{{ __('Sifarişlə bağlı bu nömrəyə yazacağıq.') }}</p>
    <label class="f"><span>{{ __('Ad') }}</span><input type="text" name="name" maxlength="60" autocomplete="given-name"></label>
    <label class="f"><span>{{ __('Soyad') }}</span><input type="text" name="surname" maxlength="60" autocomplete="family-name"></label>
    <label class="f"><span>{{ __('WhatsApp nömrəniz') }}</span><input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="050 123 45 67"></label>
  </section>
  <section data-step="1" hidden>
    <h1>{{ __('Hansı qutunu istəyirsiniz?') }}</h1>
    <p class="lead">{{ __('Ən çox sifariş olunan qutularımız.') }}</p>
    <div class="boxes" id="boxes"></div>
  </section>
  <section data-step="2" hidden>
    <h1>{{ __('Şəklinizi əlavə edin') }}</h1>
    <div id="photos"></div>
  </section>
  <section data-step="3" hidden>
    <h1>{{ __('Qutunun üstündə nə yazılsın?') }}</h1>
    <div id="texts"></div>
  </section>
  <section data-step="4" hidden>
    <h1>{{ __('Hədiyyə kağızına bükək?') }}</h1>
    <div class="two">
      <button type="button" class="choice" data-wrap="no">{{ __('Xeyr, lazım deyil') }}</button>
      <button type="button" class="choice" data-wrap="yes">{{ __('Bəli, bükün') }}</button>
    </div>
    <div class="wraps" id="wraps" hidden></div>
    <label class="f"><span>{{ __('Əlavə qeyd (istəyə bağlı)') }}</span><textarea name="note" maxlength="500"></textarea></label>
    <p class="hint">{{ __('Ödəniş və çatdırılmanı sifarişdən sonra WhatsApp-da həll edəcəyik.') }}</p>
  </section>
  {{-- One preview, moved between the photograph and the words. --}}
  <div class="stage" id="stage" hidden><canvas id="cv" role="img" aria-label="{{ __('Qutunun görünüşü') }}"></canvas></div>
  <p class="err" id="err" role="alert" hidden></p>
</form>
<div class="foot"><div>
  <div class="total" id="total" hidden><span id="what"></span><b id="sum"></b></div>
  <div class="go"><button type="button" class="back" id="back" hidden>{{ __('Geri') }}</button><button type="button" class="btn" id="next">{{ __('Davam et') }}</button></div>
</div></div>
@endif
@endsection

@section('script')
@if($boxes->isNotEmpty())
@php
  $words = [
    'next' => __('Davam et'), 'order' => __('Sifariş et'), 'sending' => __('Göndərilir…'), 'pick' => __('Şəkil seçin'), 'change' => __('Şəkli dəyiş'),
    'loading' => __('Şəkil hazırlanır…'), 'zoom' => __('Böyütmə'), 'move' => __('Şəkli barmağınızla sürüşdürüb yerini düzəldə bilərsiniz.'),
    'keep' => __('Nümunədəki yazı qalsın'), 'example' => __('Məsələn: '), 'time' => __('dəq:san (məs. 03:45)'),
    'eName' => __('Adınızı yazın.'), 'eSurname' => __('Soyadınızı yazın.'), 'ePhone' => __('Nömrəni düzgün yazın, məs. 050 123 45 67.'),
    'eBox' => __('Qutulardan birini seçin.'), 'ePhoto' => __('Şəkil əlavə edin.'), 'eBad' => __('Bu şəkil açılmadı. Başqasını seçin.'),
    'eText' => __('Bu sahəni doldurun.'), 'eTime' => __('Vaxtı dəq:san şəklində yazın, məs. 03:45.'),
    'eWrap' => __('Bəli və ya Xeyr seçin.'), 'ePaper' => __('Kağızlardan birini seçin.'),
    'eNet' => __('Göndərilmədi. İnterneti yoxlayıb yenidən basın, yazdıqlarınız qalır.'),
    'eMany' => __('Çox sayda sifariş göndərildi. Bir az sonra yenidən yoxlayın.'),
    'inside' => __('içində'), 'paper' => __('Qablaşdırma'),
  ];
  $postTo = lroute('quick.store');
@endphp
<script src="{{ asset('js/photo-shrink.js') }}?v={{ \App\Support\Assets::version('js/photo-shrink.js') }}"></script>
<script src="{{ asset('js/box-render.js') }}?v={{ \App\Support\Assets::version('js/box-render.js') }}"></script>
<script>
(function(){
  'use strict';
  var BOXES = @json($boxes), WRAPS = @json($wraps), W = @json($words), POST = @json($postTo), TOKEN = @json(csrf_token());
  var $ = function(id){ return document.getElementById(id); };
  var form = $('form'), cv = $('cv'), ctx = cv.getContext('2d');
  var step = 0, box = null, wrapOn = null, wrap = null, photos = [], texts = [], busy = false;
  var key = Array.from(crypto.getRandomValues(new Uint8Array(16)), function(b){ return ('0' + b.toString(16)).slice(-2); }).join('');

  function money(n){ n = Math.round(n * 100) / 100; return (n % 1 ? n.toFixed(2) : n) + ' ₼'; }
  function el(tag, cls, text){ var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function total(){ return box ? box.price + (wrapOn && wrap ? wrap.price : 0) : 0; }

  /* What was typed survives a phone that reloads the page after the camera. */
  function keep(){
    try { sessionStorage.setItem('nefis-quick', JSON.stringify({ name: form.name.value, surname: form.surname.value, phone: form.phone.value,
      note: form.note.value, box: box && box.id, texts: texts })); } catch (e) {}
  }

  function fail(text, field){
    $('err').textContent = text; $('err').hidden = false;
    form.querySelectorAll('.bad').forEach(function(b){ b.classList.remove('bad'); });
    if (field) { field.classList.add('bad'); field.focus(); }
    else $('err').scrollIntoView({ block: 'center' });
    return false;
  }
  function clear(){ $('err').hidden = true; form.querySelectorAll('.bad').forEach(function(b){ b.classList.remove('bad'); }); }

  /* ---- the picture of the box: the same drawing as the full design page ---- */
  var images = {};
  function image(url){
    if (!url) return null;
    if (!images[url]) { var i = new Image(); i.onload = paint; i.src = url; images[url] = i; }
    return images[url];
  }
  function layer(l){ NefisBox.drawLayer(ctx, image(l.url), l); }
  function drawPhoto(a, i){
    var p = photos[i];
    if (!a || !p || !p.pic) return;
    var r = a.rotation * Math.PI / 180, round = a.shape === 'ellipse', w = p.pic.width, h = p.pic.height;
    var c = Math.abs(Math.cos(r)), s = Math.abs(Math.sin(r));
    var fit = round ? Math.max((a.w * c + a.h * s) / w, (a.w * s + a.h * c) / h) : Math.max(a.w / w, a.h / h);
    var k = fit * p.scale;
    ctx.save();
    ctx.translate(a.x + a.w / 2, a.y + a.h / 2);
    ctx.rotate(r); ctx.beginPath();
    if (round) ctx.ellipse(0, 0, a.w / 2, a.h / 2, 0, 0, Math.PI * 2); else ctx.rect(-a.w / 2, -a.h / 2, a.w, a.h);
    ctx.clip(); ctx.rotate(-r);
    ctx.translate(p.panX * a.w, p.panY * a.h);
    if (!round) ctx.rotate(r);
    ctx.drawImage(p.pic, -w * k / 2, -h * k / 2, w * k, h * k);
    ctx.restore();
  }
  function paint(){
    if (!box) return;
    var v = box.view;
    if (cv.width !== v.tw || cv.height !== v.th) { cv.width = v.tw; cv.height = v.th; }
    ctx.clearRect(0, 0, cv.width, cv.height);
    function text(t, i){ if (t) NefisBox.drawText(ctx, texts[i] || (box.texts[i] || {}).example || '', t); }
    var base = image(v.url);
    if (base && base.naturalWidth) ctx.drawImage(base, 0, 0, v.tw, v.th);
    if (v.stack && v.stack.length) {
      v.stack.forEach(function(e){
        if (e.kind === 'layer') layer(e.layer);
        else if (e.kind === 'shape') NefisBox.drawShape(ctx, e.shape);
        else if (e.kind === 'area') drawPhoto(v.areas[e.i], e.i);
        else text(v.texts[e.i], e.i);
      });
      return;
    }
    v.layers.below.forEach(layer);
    v.shapes.below.forEach(function(s){ NefisBox.drawShape(ctx, s); });
    v.areas.forEach(drawPhoto);
    v.shapes.above.forEach(function(s){ NefisBox.drawShape(ctx, s); });
    v.layers.above.forEach(layer);
    var over = image(v.overlay);
    if (over && over.naturalWidth) ctx.drawImage(over, 0, 0, v.tw, v.th);
    v.texts.forEach(text);
  }
  function fonts(){
    box.view.texts.forEach(function(t){
      if (!t.fontFile || !t.fontFamily) return;
      try { new FontFace(t.fontFamily, 'url(' + t.fontFile + ')').load().then(function(f){ document.fonts.add(f); paint(); }).catch(function(){}); } catch (e) {}
    });
  }

  /* Dragging the photograph under the design. */
  var drag = null;
  function spot(e){ var b = cv.getBoundingClientRect(); return { x: (e.clientX - b.left) * cv.width / b.width, y: (e.clientY - b.top) * cv.height / b.height }; }
  cv.addEventListener('pointerdown', function(e){
    if (step !== 2) return;
    var at = spot(e), hit = -1;
    box.view.areas.forEach(function(a, i){ if (photos[i] && photos[i].pic && at.x >= a.x && at.x <= a.x + a.w && at.y >= a.y && at.y <= a.y + a.h) hit = i; });
    if (hit < 0) return;
    drag = { i: hit, at: at, x: photos[hit].panX, y: photos[hit].panY };
    cv.setPointerCapture(e.pointerId);
  });
  cv.addEventListener('pointermove', function(e){
    if (!drag) return;
    var at = spot(e), a = box.view.areas[drag.i], p = photos[drag.i], lim = p.scale;
    p.panX = Math.max(-lim, Math.min(lim, drag.x + (at.x - drag.at.x) / a.w));
    p.panY = Math.max(-lim, Math.min(lim, drag.y + (at.y - drag.at.y) / a.h));
    paint();
  });
  ['pointerup', 'pointercancel'].forEach(function(n){ cv.addEventListener(n, function(){ drag = null; }); });

  /* ---- the boxes ---- */
  BOXES.forEach(function(b){
    var c = el('button', 'box'); c.type = 'button'; c.dataset.id = b.id; c.setAttribute('aria-pressed', 'false');
    var i = el('img'); i.src = b.image || ''; i.alt = ''; c.appendChild(i);
    var d = el('span'); d.appendChild(el('b', '', b.name)); d.appendChild(el('span', 'p', money(b.price)));
    if (b.chocolate) d.appendChild(el('small', '', W.inside + ': ' + b.chocolate));
    c.appendChild(d);
    c.addEventListener('click', function(){ choose(b); show(2); });
    $('boxes').appendChild(c);
  });

  function choose(b, words){
    if (box !== b) {
      box = b; photos = b.photos.map(function(){ return null; });
      texts = b.texts.map(function(t, i){ return t.given ? t.example : ((words && words[i]) || ''); });
      askPhotos(); askTexts(); fonts();
    }
    document.querySelectorAll('.box').forEach(function(c){ var on = +c.dataset.id === b.id; c.classList.toggle('on', on); c.setAttribute('aria-pressed', on); });
    paint(); foot(); keep();
  }

  function askPhotos(){
    var room = $('photos'); room.textContent = '';
    box.photos.forEach(function(name, i){
      var f = el('div', 'f');
      if (box.photos.length > 1) f.appendChild(el('span', '', (i + 1) + '. ' + name));
      var pick = el('label', 'pick'), say = el('span', '', W.pick), input = el('input');
      input.type = 'file'; input.accept = 'image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif';
      pick.appendChild(say); pick.appendChild(input); f.appendChild(pick);
      var zoom = el('label', 'zoom'), range = el('input'); zoom.hidden = true;
      range.type = 'range'; range.min = 1; range.max = 3; range.step = .01; range.value = 1;
      zoom.appendChild(el('span', '', W.zoom)); zoom.appendChild(range); f.appendChild(zoom);
      var hint = el('p', 'hint', W.move); hint.hidden = true; f.appendChild(hint);
      range.addEventListener('input', function(){ if (photos[i]) { photos[i].scale = +range.value; paint(); } });
      input.addEventListener('change', function(){
        var file = input.files[0], mine = box;
        if (!file) return;
        clear(); say.textContent = W.loading; busy = true;
        ready(file).then(function(got){
          if (box !== mine) return;
          photos[i] = { file: got.file, pic: got.pic, scale: 1, panX: 0, panY: 0 };
          range.value = 1; zoom.hidden = false; hint.hidden = false; say.textContent = W.change; cv.classList.add('move'); paint();
        }).catch(function(){ say.textContent = photos[i] ? W.change : W.pick; fail(W.eBad); }).then(function(){ busy = false; input.value = ''; });
      });
      room.appendChild(f);
    });
    cv.classList.remove('move');
  }

  /* Any phone photograph as a JPEG small enough to send and large enough to print. */
  function ready(file){
    return NefisPhoto.load(file, 2600).then(function(pic){
      var w = pic.naturalWidth || pic.width, h = pic.naturalHeight || pic.height;
      var c = document.createElement('canvas'); c.width = w; c.height = h;
      var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, w, h); x.drawImage(pic, 0, 0, w, h);
      return new Promise(function(done, no){
        c.toBlob(function(b){ b ? done({ file: new File([b], 'photo.jpg', { type: 'image/jpeg' }), pic: c }) : no(); }, 'image/jpeg', .92);
      });
    });
  }

  function askTexts(){
    var room = $('texts'); room.textContent = '';
    box.texts.forEach(function(t, i){
      if (!t.ask) return;
      var f = el('div', 'f'), id = 'text-' + i, name = el('label', '', t.label); name.htmlFor = id;
      name.style.cssText = 'display:block;font-weight:600;margin-bottom:.35rem';
      var input = el(t.long ? 'textarea' : 'input'); if (!t.long) input.type = 'text';
      input.id = id; input.maxLength = t.time ? 5 : t.max; input.value = texts[i];
      input.placeholder = t.time ? W.time : (t.example ? W.example + t.example.replace(/\n/g, ' ') : '');
      function put(){
        texts[i] = input.value;
        if (t.link) box.texts.forEach(function(o, k){ if (o.link === t.link && !o.given) texts[k] = input.value; });
        paint(); keep();
      }
      input.addEventListener('input', function(){
        if (t.time) { var d = input.value.replace(/\D/g, '').slice(0, 4); input.value = d.length > 2 ? d.slice(0, 2) + ':' + d.slice(2) : d; }
        put();
      });
      f.appendChild(name); f.appendChild(input);
      if (t.example && !t.time) {
        var same = el('button', 'keep', W.keep); same.type = 'button';
        same.addEventListener('click', function(){ input.value = t.example; put(); clear(); });
        f.appendChild(same);
      }
      room.appendChild(f);
    });
  }

  /* ---- the paper ---- */
  WRAPS.forEach(function(w){
    var c = el('button', 'wrap'); c.type = 'button'; c.setAttribute('aria-pressed', 'false');
    var i = el('i'); if (w.swatch) i.dataset.bg = w.swatch; c.appendChild(i);
    c.appendChild(el('span', '', w.name)); c.appendChild(el('b', '', '+' + money(w.price)));
    c.addEventListener('click', function(){
      wrap = w; clear();
      document.querySelectorAll('.wrap').forEach(function(o){ o.classList.toggle('on', o === c); o.setAttribute('aria-pressed', o === c); });
      foot();
    });
    $('wraps').appendChild(c);
  });
  document.querySelectorAll('.choice').forEach(function(c){
    if (!WRAPS.length && c.dataset.wrap === 'yes') c.hidden = true;
    c.addEventListener('click', function(){
      wrapOn = c.dataset.wrap === 'yes'; clear();
      document.querySelectorAll('.choice').forEach(function(o){ o.classList.toggle('on', o === c); o.setAttribute('aria-pressed', o === c); });
      $('wraps').hidden = !wrapOn;
      if (wrapOn) document.querySelectorAll('.wrap i').forEach(function(i){ if (i.dataset.bg) i.style.backgroundImage = 'url("' + i.dataset.bg + '")'; });
      foot();
    });
  });

  /* ---- walking through ---- */
  function foot(){
    $('total').hidden = !box || step < 2;
    if (box) { $('what').textContent = box.name + (wrapOn && wrap ? ' + ' + W.paper : ''); $('sum').textContent = money(total()); }
    $('back').hidden = step === 0;
    $('next').textContent = step === 4 ? W.order : W.next;
  }
  function show(n, quiet){
    step = n; clear();
    document.querySelectorAll('[data-step]').forEach(function(s){ s.hidden = +s.dataset.step !== n; });
    document.querySelectorAll('#bar i').forEach(function(b, i){ b.classList.toggle('on', i <= n); });
    $('stage').hidden = n !== 2 && n !== 3;
    if (n === 2) $('photos').before($('stage'));
    if (n === 3) $('texts').before($('stage'));
    paint(); foot(); window.scrollTo(0, 0);
    if (!quiet) history.pushState({ step: n }, '');
  }
  function check(){
    clear();
    if (step === 0) {
      if (form.name.value.trim().length < 2) return fail(W.eName, form.name);
      if (form.surname.value.trim().length < 2) return fail(W.eSurname, form.surname);
      var d = form.phone.value.replace(/\D/g, '');
      if (!(d.length === 9 || (d.length === 10 && d[0] === '0') || (d.length === 12 && d.slice(0, 3) === '994'))) return fail(W.ePhone, form.phone);
    }
    if (step === 1 && !box) return fail(W.eBox);
    if (step === 2 && (busy || photos.some(function(p){ return !p; }))) return fail(busy ? W.loading : W.ePhoto);
    if (step === 3) {
      for (var i = 0; i < box.texts.length; i++) {
        var t = box.texts[i]; if (!t.ask) continue;
        if (t.time && !/^\d{2}:[0-5]\d$/.test(texts[i])) return fail(W.eTime, $('text-' + i));
        if (t.example && !texts[i].trim()) return fail(W.eText, $('text-' + i));
      }
    }
    if (step === 4) {
      if (wrapOn === null) return fail(W.eWrap);
      if (wrapOn && !wrap) return fail(W.ePaper);
    }
    return true;
  }
  $('next').addEventListener('click', function(){ if (!check()) return; keep(); step === 4 ? send() : show(step + 1); });
  $('back').addEventListener('click', function(){ history.back(); });
  form.addEventListener('submit', function(e){ e.preventDefault(); $('next').click(); });
  form.addEventListener('input', keep);
  window.addEventListener('popstate', function(e){ show(e.state && e.state.step ? e.state.step : 0, true); });

  function send(again){
    var data = new FormData();
    data.append('key', key); data.append('product_id', box.id); data.append('total', total().toFixed(2));
    ['name', 'surname', 'phone', 'note'].forEach(function(n){ data.append(n, form[n].value.trim()); });
    if (wrapOn && wrap) data.append('wrapping_id', wrap.id);
    box.texts.forEach(function(t, i){ if (!t.given) data.append('texts[' + i + ']', texts[i]); });
    photos.forEach(function(p, i){
      var a = box.view.areas[i];
      data.append('photos[' + i + ']', p.file);
      data.append('frames[' + i + ']', JSON.stringify({ scale: p.scale, rotate: 0, flip: false, panX: +p.panX.toFixed(3), panY: +p.panY.toFixed(3), ratio: +(a.w / a.h).toFixed(3), shape: a.shape }));
    });
    $('next').disabled = $('back').disabled = true; $('next').textContent = W.sending;
    fetch(POST, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN } }).then(function(r){
      if (r.status === 419 && !again) {
        /* The page sat open too long: a fresh token, and the same order once more. */
        return fetch(location.href, { credentials: 'same-origin' }).then(function(p){ return p.text(); }).then(function(h){
          var m = h.match(/TOKEN = "([^"]+)"/); if (m) TOKEN = m[1];
          send(true);
        });
      }
      if (r.ok) return r.json().then(function(j){ location.replace(j.to); });
      if (r.status === 422) return r.json().then(function(j){ var k = Object.keys(j.errors)[0]; stop(j.errors[k][0]); });
      stop(r.status === 429 ? W.eMany : W.eNet);
    }).catch(function(){ stop(W.eNet); });
  }
  function stop(text){ $('next').disabled = $('back').disabled = false; foot(); fail(text); }

  try {
    var was = JSON.parse(sessionStorage.getItem('nefis-quick') || 'null');
    if (was) {
      ['name', 'surname', 'phone', 'note'].forEach(function(n){ form[n].value = was[n] || ''; });
      var b = BOXES.filter(function(x){ return x.id === was.box; })[0]; if (b) choose(b, was.texts);
    }
  } catch (e) {}
  history.replaceState({ step: 0 }, '');
  show(0, true);
})();
</script>
@endif
@endsection
