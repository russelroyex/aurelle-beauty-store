{{--
    Content pages (Content → Pages). The address picks the design's screen: about → About Us,
    contact → Contact, faq → FAQ; every other page uses the Legal screen (sections from the
    page's headings, a contents list, the other policies as tabs). Page text conventions:
    resources/themes/aurelle/README.md.
--}}
@extends('storefront.layouts.app')

@section('title', $page->seo_title ?: $page->title)
@section('meta_description', \Illuminate\Support\Str::limit($page->seo_description ?: \App\Support\RichText::text((string) $page->intro), 160))
@section('body_class', 'page-'.$page->slug)

@section('content')
@php
    $view = match ($page->slug) { 'about', 'about-us' => 'about', 'contact', 'contact-us' => 'contact', 'faq' => 'faq', default => 'legal' };
    $sections = \App\Support\Themes\Aurelle::sections($page->body);
    $heading = \App\Support\Themes\Aurelle::pair((string) ($page->heading ?: $page->title));
    $pictures = \App\Support\Themes\Aurelle::pageImages($page);
@endphp
@include('storefront.pages.'.$view)
@endsection
