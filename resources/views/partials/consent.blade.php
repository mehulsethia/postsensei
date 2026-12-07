{{-- What the cookie banner asks about (resources/js/lib/cookieConsent.ts): Google Tag Manager
     loads from JavaScript only once the visitor grants marketing cookies, never from here. --}}
@if(filled(config('services.gtm.id')))
<meta name="gtm-id" content="{{ config('services.gtm.id') }}">
@endif
@if(config('legal.enabled'))
<meta name="cookie-policy-url" content="{{ route('legal.show', ['page' => 'cookies']) }}">
@endif
