{{-- /shop, a category, New in and Sale: the design's Shop screen (partials/listing). A category
     shows its own name and description (Products → Categories); the built-in lists use the
     design's titles (theme texts). One concern chosen: its name and description. --}}
@extends('storefront.layouts.app')

@php
    $slug = request()->route('slug');
    $concernOnly = count((array) request()->query('concern', [])) === 1 ? \App\Models\Concern::query()->active()->where('slug', (array) request()->query('concern'))->first() : null;
    [$heading, $sub] = match (true) {
        isset($category) && $category => [$category->name, \App\Support\RichText::text((string) $category->description)],
        $slug === 'new-in' => [__('aurelle.shop.title_new'), __('aurelle.shop.sub_new')],
        $slug === 'sale' => [__('aurelle.shop.title_sale'), __('aurelle.shop.sub_sale')],
        $concernOnly !== null => [$concernOnly->name, (string) $concernOnly->description],
        default => [__('aurelle.shop.title_all'), __('aurelle.shop.sub_all')],
    };
@endphp

@section('title', $metaTitle ?? $heading)
@section('meta_description', \Illuminate\Support\Str::limit(\App\Support\RichText::text((string) ($metaDescription ?? $sub)), 160))
@section('body_class', 'page-shop')
@if ($products->currentPage() > 1)@section('canonical', $products->url($products->currentPage()))@endif

@section('content')
    @include('storefront.partials.listing', ['title' => $heading, 'sub' => $sub, 'crumb' => ! request()->routeIs('shop', '*.shop')])
@endsection
