{{-- The place a customer comes to for his box. --}}
<div class="pickup-place">
  <b>📍 {{ $place['address'] }}</b>
  @if($place['hours'])<span>🕒 {{ __('Açıqdır: :hours', ['hours' => $place['hours']]) }}</span>@endif
  <span class="pickup-links">
    @if($place['phone'])<a href="tel:{{ preg_replace('/[^+\d]/', '', $place['phone']) }}">📞 {{ $place['phone'] }}</a>@endif
    @if($place['map'])<a href="{{ $place['map'] }}" target="_blank" rel="noopener">🗺 {{ __('Xəritədə aç') }}</a>@endif
  </span>
</div>
