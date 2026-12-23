<x-filament-panels::page>
  <x-filament::section>
    <x-slot name="heading">Müştəriyə göndərilən mesaj</x-slot>
    <x-slot name="description">Kopyalayıb WhatsApp-a yapışdırın.</x-slot>
    <div x-data="{ done: '', copy(what, name) { navigator.clipboard.writeText(what).then(() => { this.done = name; setTimeout(() => this.done = '', 2000) }) } }">
      <pre style="white-space:pre-wrap; font:inherit; padding:.85rem 1rem; border:1px solid rgba(128,128,128,.3); border-radius:.6rem; margin-bottom:.9rem;" x-ref="message">{{ $this->message() }}</pre>
      <div style="display:flex; flex-wrap:wrap; gap:.6rem;">
        <x-filament::button type="button" x-on:click="copy($refs.message.textContent, 'message')">
          <span x-text="done === 'message' ? 'Kopyalandı ✓' : 'Mesajı kopyala'">Mesajı kopyala</span>
        </x-filament::button>
        <x-filament::button type="button" color="gray" x-on:click="copy('{{ route('quick.show') }}', 'link')">
          <span x-text="done === 'link' ? 'Kopyalandı ✓' : 'Yalnız linki kopyala'">Yalnız linki kopyala</span>
        </x-filament::button>
        <x-filament::button tag="a" color="gray" href="{{ route('quick.show') }}" target="_blank">Səhifəni aç</x-filament::button>
      </div>
    </div>
    <p style="margin-top:1rem; font-size:.9rem;">Hazırda səhifədə:
      <b>{{ $this->boxes()->map(fn ($b) => $b->name . ' (' . \App\Support\Price::format(\App\Support\QuickOrder::price($b)) . ')')->implode(', ') ?: 'uyğun qutu yoxdur' }}</b></p>
  </x-filament::section>

  <form wire:submit="save" style="display:flex; flex-direction:column; gap:1.5rem;">
    {{ $this->form }}
    <div><x-filament::button type="submit">Yadda saxla</x-filament::button></div>
  </form>
</x-filament-panels::page>
