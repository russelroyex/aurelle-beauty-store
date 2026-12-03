{{-- Search results: the Shop screen with the words searched for as its title. --}}
@extends('storefront.layouts.app')

@section('title', $term !== '' ? __('aurelle.shop.results_for', ['term' => $term]) : __('aurelle.shop.search'))
@section('body_class', 'page-shop page-search')
@section('noindex', true)

@section('content')
    @php
        // A term too short to search (or none): the page opens with no results, and the filters
        // count over the whole shop.
        if ($products === null) {
            $products = new \Illuminate\Pagination\LengthAwarePaginator(new \Illuminate\Database\Eloquent\Collection, 0, (int) config('store.themes.aurelle.per_page', 9));
            $facets = app(\App\Services\Catalog\ProductFacets::class)->counts(app(\App\Services\Catalog\StorefrontCatalog::class)->products()->whereRaw('1 = 0'));
        }
    @endphp
    @include('storefront.partials.listing', [
        'title' => $term !== '' ? __('aurelle.shop.results_for', ['term' => $term]) : __('aurelle.shop.search'),
        'sub' => $term !== '' ? __('aurelle.shop.search_sub') : '',
        'category' => null, 'subcategories' => collect(), 'products' => $products, 'facets' => $facets,
    ])
@endsection
