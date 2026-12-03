{{-- One article (the design's Blog Details screen): category, title, author and reading time,
     the large picture, the text written in the admin, its "Key takeaways", the products linked
     to it ("Shop the story") and three more stories. --}}
@extends('storefront.layouts.app')

@section('title', $article->seo_title ?: $article->title)
@section('meta_description', \Illuminate\Support\Str::limit($article->seo_description ?: (string) $article->excerpt, 160))
@section('og_type', 'article')
@section('body_class', 'page-article')

@section('content')
@php
    $products->loadMissing('brandRecord');
    $author = $article->author ?: settings()->trans('general.store_name');
    $initials = mb_strtoupper(collect(preg_split('/\s+/', trim($author)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    $takeaways = \App\Support\Themes\Aurelle::lines((string) $article->takeaways);
    $tk = [[18, 19, 20], [21, 22, 23], [24, 25, 26], [27, 28, 29]];
@endphp
<main class="blog-details-section" data-screen-label="Blog Details">
  <div class="blog-details__div-2"><a class="blog-details__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.blog_details.home') }}</a><span>/</span><a href="{{ store_route('journal') }}">{{ __('aurelle.journal.journal') }}</a>@if ($article->category)<span>/</span><span class="blog-details__span-4">{{ $article->category->name }}</span>@endif</div>
  <div class="blog-details__div-5">
    @if ($article->category)<span class="blog-details__span-6">{{ $article->category->name }}</span>@endif
    <h1 class="blog-details__h-7">{{ $article->title }}</h1>
    <span class="blog-details__span-8"><span class="blog-details__span-9">{{ $initials }}</span>{{ $author }} · {{ trans_choice('aurelle.journal.minutes', $article->minutes(), ['count' => $article->minutes()]) }} · {{ $article->published_at?->translatedFormat('M Y') }}</span>
  </div>
  <div class="blog-details__div-10"><div class="blog-details__div-11" data-parallax="0.08" style="background-image:{{ \App\Support\Themes\Aurelle::bg($article->image) }}" role="img" aria-label="{{ $article->image?->alt ?? $article->title }}"></div></div>
  <div class="blog-details__div-12">
    <article class="blog-details__article-13">
      @if ($article->excerpt)<p class="blog-details__p-14">{{ $article->excerpt }}</p>@endif
      <div class="au-rich au-article">{!! \App\Support\RichText::render((string) $article->body) !!}</div>
      @if ($takeaways)
        <h2 class="blog-details__h-16">{{ __('aurelle.blog_details.key_takeaways') }}</h2>
        <div class="blog-details__div-17">
          @foreach (array_slice($takeaways, 0, 4) as $k => $line)
            @php [$box, $ic, $svg] = $tk[$k]; @endphp
            <div class="blog-details__div-{{ $box }}"><span class="blog-details__span-{{ $ic }}"><svg class="blog-details__svg-{{ $svg }}" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"></path></svg></span>{{ $line }}</div>
          @endforeach
        </div>
      @endif
    </article>
    @if ($products->isNotEmpty())
      <aside class="sidebar__aside-169">
        <span class="sidebar__span-170">{{ __('aurelle.sidebar.shop_the_story') }}</span>
        @foreach ($products as $p)
          @php $it = \App\Support\Themes\AurelleCards::card($p); @endphp
          <a class="sidebar__button-171" data-btn href="{{ $it['url'] }}"><span class="sidebar__span-172" style="background-image:{{ $it['bg'] }}"></span><span class="sidebar__span-173"><span class="sidebar__span-174">{{ $it['brand'] }}</span><span class="sidebar__span-175">{{ $it['name'] }}</span><span class="sidebar__span-176">{{ $it['priceStr'] }}</span></span></a>
        @endforeach
      </aside>
    @endif
  </div>
  @if ($more->isNotEmpty())
    <div class="sidebar__div-177">
      <div class="sidebar__div-178"><span class="sidebar__span-179">{{ __('aurelle.sidebar.keep_reading') }}</span><a class="sidebar__button-180" data-btn href="{{ store_route('journal') }}">{{ __('aurelle.sidebar.all_stories') }}</a></div>
      <div class="sidebar__div-181">@foreach ($more as $j)<a class="sidebar__article-182" href="{{ store_route('journal.show', ['slug' => $j->slug]) }}"><div class="sidebar__div-183"><div class="sidebar__div-184" style="background-image:{{ \App\Support\Themes\Aurelle::bg($j->image, 'medium') }}"></div></div>@if ($j->category)<span class="sidebar__span-185">{{ $j->category->name }}</span>@endif<span class="sidebar__span-186">{{ $j->title }}</span></a>@endforeach</div>
    </div>
  @endif
</main>
@endsection
