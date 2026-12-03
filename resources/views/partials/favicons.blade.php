{{-- The site icon, used by the storefront, the admin and the sign-in pages alike.
     The active theme's icon wins; otherwise the files in public/ (replace them to use
     your own). --}}
@php
    $themeIcon = 'themes/'.config('store.theme').'/favicon.png';
    $themeIcon180 = 'themes/'.config('store.theme').'/favicon-180.png';
    $hasThemeIcon = file_exists(public_path($themeIcon));
    // A version on each address, so browsers (which keep favicons a long time) fetch a new icon.
    $v = fn (string $file) => file_exists(public_path($file)) ? '?v='.filemtime(public_path($file)) : '';
@endphp
@if ($hasThemeIcon)
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset($themeIcon).$v($themeIcon) }}">
    <link rel="icon" href="{{ asset('favicon.ico').$v('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset(file_exists(public_path($themeIcon180)) ? $themeIcon180 : $themeIcon).$v(file_exists(public_path($themeIcon180)) ? $themeIcon180 : $themeIcon) }}">
@else
    <link rel="icon" href="{{ asset('favicon.ico').$v('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png').$v('apple-touch-icon.png') }}">
@endif
<link rel="manifest" href="{{ asset('site.webmanifest').$v('site.webmanifest') }}">
{{-- A theme layout may set its own colour; this is the default. --}}
@unless (View::hasSection('theme_page'))<meta name="theme-color" content="#22262a">@endunless
