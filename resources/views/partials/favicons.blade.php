{{-- Site icons. A favicon uploaded in admin settings (branding) overrides the built-in set. --}}
@if ($fav = upload_url(setting('favicon')))
<link rel="icon" href="{{ $fav }}">
@else
<link rel="icon" href="{{ asset_v('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset_v('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset_v('favicon-32x32.png') }}" type="image/png" sizes="32x32">
<link rel="icon" href="{{ asset_v('favicon-16x16.png') }}" type="image/png" sizes="16x16">
@endif
<link rel="apple-touch-icon" href="{{ asset_v('apple-touch-icon.png') }}" sizes="180x180">
<link rel="manifest" href="{{ asset_v('site.webmanifest') }}">
