@php
  $b = $this->book;
  $fmt = fn ($v) => \App\Support\Price::format($v);
  $d = $this->date();
  $net = $b['in'] - $b['out'];
@endphp
<x-filament-panels::page>
  <style>
    .db-nav{ display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; }
    .db-nav button{ padding:.45rem .9rem; border-radius:999px; border:1px solid rgba(128,128,128,.3); font-size:.875rem; font-weight:500; }
    .db-nav input{ padding:.4rem .7rem; border-radius:.6rem; border:1px solid rgba(128,128,128,.3); background:transparent; font-size:.875rem; }
    .db-nav .day{ font-size:1.05rem; font-weight:600; margin-left:.4rem; }
    .db-grid{ display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(12rem, 1fr)); }
    .db-card{ border:1px solid rgba(128,128,128,.25); border-radius:.9rem; padding:1rem 1.1rem; background:rgba(128,128,128,.04); }
    .db-card .k{ font-size:.8rem; opacity:.7; margin-bottom:.35rem; }
    .db-card .v{ font-size:1.5rem; font-weight:700; font-variant-numeric:tabular-nums; }
    .db-card .s{ font-size:.78rem; opacity:.65; margin-top:.35rem; line-height:1.45; }
    .db-in .v{ color:#16a34a; } .db-out .v{ color:#dc2626; }
    .db-net{ border-color:#d97706; background:rgba(217,119,6,.08); }
    .db-cols{ display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(20rem, 1fr)); }
    .db-h{ font-size:1rem; font-weight:600; margin:.25rem 0 .6rem; }
    .db-table{ width:100%; border-collapse:collapse; font-size:.875rem; }
    .db-table th{ text-align:left; font-weight:600; opacity:.7; padding:.45rem .5rem; border-bottom:1px solid rgba(128,128,128,.25); }
    .db-table td{ padding:.5rem .5rem; border-bottom:1px solid rgba(128,128,128,.12); font-variant-numeric:tabular-nums; vertical-align:top; }
    .db-table .n{ text-align:right; white-space:nowrap; }
    .db-del{ font-size:.75rem; color:#dc2626; opacity:.8; }
    .db-empty{ font-size:.85rem; opacity:.6; padding:.6rem 0; }
    .db-neg{ color:#dc2626; } .db-pos{ color:#16a34a; }
    .db-note{ font-size:.8rem; opacity:.7; line-height:1.6; }
  </style>

  <div class="db-nav">
    <button type="button" wire:click="shift(-1)">← Dünən</button>
    <button type="button" wire:click="goToday">Bu gün</button>
    <button type="button" wire:click="shift(1)">Sabah →</button>
    <input type="date" wire:model.live="day">
    <span class="day">{{ $d->format('d.m.Y') }}{{ $d->isToday() ? ' · bu gün' : '' }}</span>
  </div>

  <div class="db-grid">
    <div class="db-card db-in">
      <div class="k">Gəlir</div>
      <div class="v">{{ $fmt($b['in']) }}</div>
      <div class="s">{{ $b['incomes']->count() }} yazı</div>
    </div>
    <div class="db-card db-out">
      <div class="k">Xərc</div>
      <div class="v">{{ $fmt($b['out']) }}</div>
      <div class="s">{{ $b['expenses']->count() }} yazı</div>
    </div>
    <div class="db-card db-net">
      <div class="k">Günün qalığı</div>
      <div class="v {{ $net < 0 ? 'db-neg' : '' }}">{{ $fmt($net) }}</div>
      <div class="s">gəlir − xərc</div>
    </div>
    <div class="db-card">
      <div class="k">Saytdan ödənilmiş sifarişlər</div>
      <div class="v">{{ $fmt($b['site_sum']) }}</div>
      <div class="s">{{ $b['site_count'] }} sifariş · yalnız məlumat üçün, yuxarıdakı gəlirə qatılmır</div>
    </div>
  </div>

  <div class="db-cols">
    <x-filament::section>
      <div class="db-h">Gəlirlər</div>
      @if($b['incomes']->isEmpty())
        <div class="db-empty">Bu gün üçün gəlir yazılmayıb. Yuxarıda «Gəlir yaz» basın.</div>
      @else
        <table class="db-table">
          <thead><tr><th>Növ</th><th>Qeyd</th><th class="n">Məbləğ</th><th></th></tr></thead>
          <tbody>
            @foreach($b['incomes'] as $row)
              <tr wire:key="in-{{ $row->id }}">
                <td>{{ $row->category }}</td>
                <td>{{ $row->note ?: '—' }}</td>
                <td class="n db-pos">{{ $fmt($row->amount) }}</td>
                <td class="n"><button type="button" class="db-del" wire:click="deleteIncome({{ $row->id }})" wire:confirm="Bu gəlir silinsin?">Sil</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </x-filament::section>

    <x-filament::section>
      <div class="db-h">Xərclər</div>
      @if($b['expenses']->isEmpty())
        <div class="db-empty">Bu gün üçün xərc yazılmayıb. Yuxarıda «Xərc yaz» basın.</div>
      @else
        <table class="db-table">
          <thead><tr><th>Növ</th><th>Qeyd</th><th class="n">Məbləğ</th><th></th></tr></thead>
          <tbody>
            @foreach($b['expenses'] as $row)
              <tr wire:key="out-{{ $row->id }}">
                <td>{{ $row->category }}</td>
                <td>{{ $row->note ?: '—' }}</td>
                <td class="n db-neg">{{ $fmt($row->amount) }}</td>
                <td class="n"><button type="button" class="db-del" wire:click="deleteExpense({{ $row->id }})" wire:confirm="Bu xərc silinsin?">Sil</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </x-filament::section>
  </div>

  <x-filament::section>
    <div class="db-h">Son 7 gün</div>
    <table class="db-table">
      <thead><tr><th>Gün</th><th class="n">Gəlir</th><th class="n">Xərc</th><th class="n">Qalıq</th></tr></thead>
      <tbody>
        @foreach($b['week'] as $w)
          <tr wire:key="wk-{{ $w['day']->toDateString() }}">
            <td><button type="button" wire:click="$set('day', '{{ $w['day']->toDateString() }}')" style="text-decoration:underline">{{ $w['day']->format('d.m.Y') }}</button></td>
            <td class="n">{{ $fmt($w['in']) }}</td>
            <td class="n">{{ $fmt($w['out']) }}</td>
            <td class="n {{ $w['net'] < 0 ? 'db-neg' : '' }}">{{ $fmt($w['net']) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <p class="db-note" style="margin-top:.6rem">
      {{ $d->format('m.Y') }} ayı: gəlir {{ $fmt($b['month_in']) }} · xərc {{ $fmt($b['month_out']) }} ·
      qalıq <b>{{ $fmt($b['month_in'] - $b['month_out']) }}</b>.
      Xərclər «Xərclər» bölməsi ilə eynidir və Balansda sayılır.
    </p>
  </x-filament::section>
</x-filament-panels::page>
