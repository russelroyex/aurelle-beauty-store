{{--
    Aurelle error pages. Laravel's own error views (resources/views/errors/*.blade.php) extend
    this layout, so the theme decides here: a shopper's "page not found" gets the designed page
    (errors/not-found); every other error, and anything under the admin, the plain page.
--}}
@php
    $adminPath = trim((string) config('store.admin_path', 'admin'), '/');
    $isAdmin = request()->is($adminPath, $adminPath.'/*');
    // A missing page matches no route, so the language comes from the address (/ar/…) here.
    $prefix = request()->segment(1);
    if (! $isAdmin && $prefix && $prefix !== config('app.locale') && array_key_exists($prefix, app(\App\Support\Localization::class)->locales())) {
        app()->setLocale($prefix);
    }
@endphp
@if ((string) $code === '404' && ! $isAdmin)
    @include('errors.not-found')
@else
    @include('errors.plain', ['code' => $code])
@endif
