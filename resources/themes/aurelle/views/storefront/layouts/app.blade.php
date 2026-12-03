{{--
    Aurelle storefront layout — structure and classes from the design (beauty_product_html).

    A page sets @section('title'), @section('body_class', 'page-…'), and may set
    @section('bare') (checkout: no header, menus or footer) or @section('footer_gap', 'home').
    The design's own state (menus, drawers, sliders) is driven by js/theme.js.
--}}
@php
    $localization = app(\App\Support\Localization::class);
    $storeName = settings()->trans('general.store_name') ?? config('app.name');
    $pageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5);
    $fullTitle = $pageTitle ? $pageTitle.' | '.$storeName : ((settings()->trans('general.meta_title')) ?: $storeName);
    if ($pageTitle && mb_strlen($fullTitle) > 65) {
        $fullTitle = $pageTitle;
    }
    $description = html_entity_decode(trim($__env->yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5) ?: settings()->trans('general.meta_description');
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $bodyClass = trim($__env->yieldContent('body_class')) ?: 'page-default';
    $customCode = app(\App\Services\Theme\CustomCode::class);
    $theme = app(\App\Services\Theme\ThemeSettings::class);
    $chrome = \App\Support\Themes\AurelleChrome::data();
    $bare = View::hasSection('bare');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $localization->direction() }}" class="{{ auth('web')->check() ? 'is-signed-in' : 'is-guest' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullTitle }}</title>
    @foreach (app()->getLocale() === 'ar' ? [] : ['poppins/files/poppins-latin-600-normal.woff2', 'montserrat/files/montserrat-latin-400-normal.woff2'] as $font)
        @php try { $fontUrl = \Illuminate\Support\Facades\Vite::asset('node_modules/@fontsource/'.$font); } catch (\Throwable) { $fontUrl = null; } @endphp
        @if ($fontUrl)<link rel="preload" href="{{ $fontUrl }}" as="font" type="font/woff2" crossorigin>@endif
    @endforeach
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    @hasSection('noindex')<meta name="robots" content="noindex, follow">@else<meta name="robots" content="index, follow, max-image-preview:large">@endif
    <link rel="canonical" href="{{ $canonical }}">
    <meta name="theme-color" content="#B5606F">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:title" content="{{ $pageTitle ?: $fullTitle }}">
    @if ($description)<meta property="og:description" content="{{ $description }}">@endif
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_AE' : 'en_US' }}">
    {{-- Share picture: the page's own (@section('og_image')), else the store's default. --}}
    @php $ogImage = trim($__env->yieldContent('og_image')) ?: asset('themes/aurelle/share.jpg'); @endphp
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ $ogImage }}">
    @stack('meta')

    @section('theme_page', true)
    @include('partials.favicons')
    @include('storefront.partials.analytics')

    @php $bare_path = '/'.ltrim(preg_replace('#^/'.preg_quote($localization->current(), '#').'(/|$)#', '/', '/'.ltrim(request()->path(), '/')), '/'); @endphp
    @if (count($localization->locales()) > 1)
        @foreach ($localization->locales() as $code => $meta)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ $localization->url($bare_path, $code) }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ $localization->url($bare_path, $localization->default()) }}">
    @endif

    @vite(['resources/themes/aurelle/css/theme.css', 'resources/themes/aurelle/js/theme.js'])
    @if ($css = $customCode->css())<style id="custom-css">{!! $css !!}</style>@endif
    {!! $customCode->html('head') !!}
</head>
<body class="{{ $bodyClass }}" data-toast="{{ session('store_toast') ?? session('success') ?? session('status') }}" data-toast-error="{{ session('error') }}"
      data-cart-url="{{ store_route('cart') }}" data-drawer-url="{{ store_route('cart.drawer') }}" data-add-url="{{ store_route('cart.add') }}"
      data-suggest-url="{{ Route::has('search.suggest') ? store_route('search.suggest') : '' }}" data-search-url="{{ store_route('search') }}"
      data-currency-url="{{ route('currency.switch') }}" data-msg-added="{{ __('aurelle.common.added') }}" data-msg-error="{{ __('aurelle.common.error') }}"
      data-msg-products="{{ __('aurelle.header.count_products') }}" data-msg-suggestions="{{ __('aurelle.header.suggestions') }}" data-msg-no-matches="{{ __('aurelle.header.no_matches_for_q') }}">
<a href="#content" class="au-sr au-sr-focus">{{ __('store.common.skip_to_content') }}</a>
<div data-body="1" data-align="left" data-flip="0" data-width="wide" data-space="normal" data-corner="round" data-motion="on">
<div class="layout__div-1">
    @unless ($bare)
        @include('storefront.partials.header')
    @endunless

    <div id="content">
        @yield('content')
    </div>

    @unless ($bare)
        @include('storefront.partials.footer')
    @endunless
</div>
</div>

@unless ($bare)
    @include('storefront.partials.overlays')
@endunless
<div class="sidebar__div-350" data-progress="1"></div>
<div class="sidebar__div-351" data-cursor="1"></div>
<div class="sidebar__div-352" data-cursor-dot="1"></div>
<button class="sidebar__button-353" type="button" aria-label="{{ __('aurelle.sidebar.back_to_top') }}" data-to-top hidden>
    <svg class="sidebar__svg-354" viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"></path></svg>
</button>
<div class="sidebar__div-355" data-toast-box role="status" aria-live="polite" hidden>
    <span class="sidebar__span-356" data-toast-text></span>
    <button class="sidebar__button-357" type="button" data-open-cart hidden>{{ __('aurelle.sidebar.view_bag') }}</button>
</div>

{!! $customCode->html('body') !!}
@if ($theme->previewing())
    <div class="au-preview-bar">
        <span>{{ __('store.theme_preview.banner') }}</span>
        <a href="{{ route('admin.online-store.preview.exit') }}">{{ __('store.theme_preview.exit') }}</a>
    </div>
@endif
@include('storefront.partials.recaptcha')
</body>
</html>
