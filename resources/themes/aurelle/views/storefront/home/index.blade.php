{{--
    Aurelle homepage — the design's sections, top to bottom. Which are shown and their order:
    Admin → Online Store → Customize. Data: App\Support\Themes\AurelleHome.
--}}
@extends('storefront.layouts.app')

@section('body_class', 'page-home')
@section('og_image', app(\App\Support\Themes\AurelleHome::class)->shareImage() ?? '')

@push('meta')
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! \App\Services\Seo\StructuredData::encode(app(\App\Services\Seo\StructuredData::class)->website()) !!}</script>
@endpush

@section('content')
    @php $home = app(\App\Support\Themes\AurelleHome::class); @endphp
    @foreach (app(\App\Services\Theme\ThemeSettings::class)->visibleSections() as $section)
        {{-- Only Aurelle's own sections: an unknown saved name is skipped instead of breaking the page. --}}
        @if (view()->exists('storefront.home.sections.'.$section) && is_file(resource_path('themes/'.config('store.theme').'/views/storefront/home/sections/'.$section.'.blade.php')))
            @include('storefront.home.sections.'.$section)
        @endif
    @endforeach
@endsection
