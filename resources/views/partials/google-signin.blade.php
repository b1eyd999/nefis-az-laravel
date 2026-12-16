{{-- Google's own button. Nothing at all while the shop has no client ID, and
     nothing on the page until Google's script has really arrived.
     $next: 'checkout' to come back to the order being placed.
     $words: 'signup_with' or 'signin_with'. --}}
@if(\App\Support\GoogleSignIn::on())
  <div class="g-door" id="g-door" hidden
       data-client="{{ \App\Support\GoogleSignIn::clientId() }}"
       data-nonce="{{ \App\Support\GoogleSignIn::nonce() }}"
       data-post="{{ lroute('google.store') }}"
       data-token="{{ csrf_token() }}"
       data-next="{{ $next ?? '' }}"
       data-words="{{ $words ?? 'continue_with' }}"
       data-lang="{{ \App\Support\Locale::current() }}">
    <div class="g-door-panel">
      <p class="g-door-title">{{ __('Google ilə bir toxunuşla') }}</p>
      <p class="g-door-text">{{ __('Şifrə yazmaq lazım deyil') }}</p>
      <div class="g-door-button" id="g-door-button"></div>
    </div>
    <p class="g-door-or"><span>{{ __('və ya') }}</span></p>
  </div>
  <script defer src="{{ asset('js/google-signin.js') }}?v={{ \App\Support\Assets::version('js/google-signin.js') }}"></script>
@endif
