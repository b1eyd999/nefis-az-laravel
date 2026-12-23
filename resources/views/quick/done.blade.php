@extends('quick.layout')
@section('title', __('Sifarişiniz qəbul olundu'))
@section('style')
  .sum{ background:var(--paper); border:1px solid var(--line); border-radius:1rem; padding:1rem 1.1rem; margin:1.25rem 0; }
  .sum div{ display:flex; justify-content:space-between; gap:1rem; padding:.35rem 0; }
  .sum span:last-child{ text-align:right; font-variant-numeric:tabular-nums; }
  .sum .all{ border-top:1px solid var(--line); margin-top:.4rem; padding-top:.7rem; font-weight:700; font-size:1.15rem; }
@endsection
@section('content')
  <h1>{{ __('Sifarişiniz qəbul olundu') }}</h1>
  <p class="lead">{{ __('Ödəniş və çatdırılma üçün bizə WhatsApp-da yazın. Mesaj hazırdır, sadəcə göndərin.') }}</p>
  <div class="sum">
    <div><span>{{ __('Sifariş') }}</span><span><b>№{{ $order->id }}</b></span></div>
    @if($line)
      <div><span>{{ $line->product_name }}</span><span>{{ \App\Support\Price::format((float) $line->price + (float) $line->chocolate_price) }}</span></div>
      @if($line->wrapping_name)
        <div><span>{{ __('Qablaşdırma') }}: {{ __($line->wrapping_name) }}</span><span>{{ \App\Support\Price::format($line->wrapping_price) }}</span></div>
      @endif
    @endif
    <div class="all"><span>{{ __('Cəmi') }}</span><span>{{ \App\Support\Price::format($order->total()) }}</span></div>
  </div>
  @if($whatsapp)
    <a class="btn wa" href="{{ $whatsapp }}" rel="noopener">{{ __('WhatsApp-da ödənişə keç') }}</a>
  @endif
@endsection
@section('script')
<script>try { sessionStorage.removeItem('nefis-quick'); } catch (e) {}</script>
@endsection
