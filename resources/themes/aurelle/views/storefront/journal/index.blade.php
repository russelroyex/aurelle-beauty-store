{{-- The journal (Content → Journal): the design's Journal screen with its category pills (links,
     ?category=…) and 12 articles a page. --}}
@extends('storefront.layouts.app')

@section('title', $chosen ? $chosen->name.' · '.__('aurelle.journal.journal') : __('aurelle.journal.the_aurelle_journal'))
@section('body_class', 'page-journal')

@section('content')
@php $pill = fn (bool $on) => 'border:1px solid '.($on ? '#222634' : '#E1E8F2').';background:'.($on ? '#222634' : '#FFFFFF').';color:'.($on ? '#FFFFFF' : '#222634'); @endphp
<main class="journal-section" data-screen-label="Journal">
  <div class="journal__div-2"><a class="journal__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.journal.home') }}</a><span>/</span><span class="journal__span-4">{{ __('aurelle.journal.journal') }}</span></div>
  <div class="journal__div-5">
    <div class="journal__div-6" data-glow="1"></div>
    <div class="journal__div-7">
      <div class="journal__div-8"><span class="journal__span-9"></span>{{ __('aurelle.journal.the_aurelle_journal') }}</div>
      <h1 class="journal__h-10">{{ __('aurelle.journal.notes_on') }} <em class="journal__em-11">{{ __('aurelle.journal.beauty') }}</em></h1>
      <p class="journal__p-12">{{ __('aurelle.journal.routines_ingredient_deep_dives') }}</p>
    </div>
  </div>
  @if ($categories->count() > 1)
    <nav class="journal__div-13" aria-label="{{ __('aurelle.journal.topics') }}">
      <a class="journal__button-14" data-btn href="{{ store_route('journal') }}" style="{{ $pill(! $chosen) }}" @unless ($chosen) aria-current="page" @endunless>{{ __('aurelle.home_best_sellers.all') }}</a>
      @foreach ($categories as $c)<a class="journal__button-14" data-btn href="{{ store_route('journal', ['category' => $c->slug]) }}" style="{{ $pill($chosen?->id === $c->id) }}" @if ($chosen?->id === $c->id) aria-current="page" @endif>{{ $c->name }}</a>@endforeach
    </nav>
  @endif
  <div class="journal__div-15">
    @forelse ($articles as $j)
      <a class="journal__article-16" href="{{ store_route('journal.show', ['slug' => $j->slug]) }}">
        <div class="journal__div-17"><div class="journal__div-18" style="background-image:{{ \App\Support\Themes\Aurelle::bg($j->image) }}"></div>@if ($j->category)<span class="journal__span-19">{{ $j->category->name }}</span>@endif</div>
        <div class="journal__div-20"><h2 class="journal__span-21">{{ $j->title }}</h2><span class="journal__span-22"><span>{{ trans_choice('aurelle.journal.minutes', $j->minutes(), ['count' => $j->minutes()]) }}</span><span class="journal__span-23">{{ __('aurelle.journal.read') }}<svg class="journal__svg-24" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></span></div>
      </a>
    @empty
      <div class="au-empty"><div class="au-empty-ico" aria-hidden="true"><x-store.icon name="flask" :size="30" :stroke="1.5" /></div><h2 class="au-h3">{{ __('aurelle.journal.empty') }}</h2></div>
    @endforelse
  </div>
  @include('storefront.account.pager', ['page' => $articles])
</main>
@endsection
