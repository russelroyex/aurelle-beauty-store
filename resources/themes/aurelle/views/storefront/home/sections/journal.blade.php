{{-- The journal: the editor's pick (or newest) article large, four more beside it (Content → Journal). --}}
@php $articles = Route::has('journal.show') ? $home->journal() : collect(); $lead = $articles->first(); @endphp
@if ($lead)
<section class="home-journal-section" data-reveal="1" data-screen-label="Home · Journal">
  <div class="home-journal__div-2">
    <div class="home-journal__div-3"><div class="home-journal__div-4"><span class="home-journal__span-5"></span>{{ __('aurelle.home_journal.the_aurelle_journal') }}</div><h2 class="home-journal__h-6">{{ __('aurelle.home_journal.notes_on') }} <em class="home-journal__em-7">{{ __('aurelle.home_journal.beauty') }}</em></h2></div>
    <a class="home-journal__button-8" data-btn href="{{ store_route('journal') }}">{{ __('aurelle.home_journal.read_the_journal') }}<svg class="home-journal__svg-9" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
  </div>
  <div class="home-journal__div-10">
    <a class="home-journal__article-11" href="{{ store_route('journal.show', ['slug' => $lead->slug]) }}">
      <div class="home-journal__div-12">
        <div class="home-journal__div-13" style="background-image:{{ \App\Support\Themes\Aurelle::bg($lead->image) }}"></div>
        @if ($lead->is_pick)<span class="home-journal__span-14">{{ __('aurelle.home_journal.editor_s_pick') }}</span>@endif
        <span class="home-journal__span-15"><svg class="home-journal__svg-16" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
      </div>
      <div class="home-journal__div-17">
        <div class="home-journal__div-18">{{ __('aurelle.home_journal.tag_mins', ['tag' => $lead->category?->name, 'mins' => trans_choice('aurelle.journal.minutes', $lead->minutes(), ['count' => $lead->minutes()])]) }}</div>
        <h3 class="home-journal__h-19">{{ $lead->title }}</h3>
        @if ($lead->excerpt)<p class="home-journal__p-20">{{ $lead->excerpt }}</p>@endif
      </div>
    </a>
    <div class="home-journal__div-21">
      @foreach ($articles->skip(1) as $j)
        <a class="home-journal__article-22" href="{{ store_route('journal.show', ['slug' => $j->slug]) }}">
          <div class="home-journal__div-23">
            <span class="home-journal__span-24"><span class="home-journal__span-25" style="background-image:{{ \App\Support\Themes\Aurelle::bg($j->image, 'small') }}"></span></span>
            <span class="home-journal__span-26">
              <span class="home-journal__span-27">{{ $j->category?->name }}</span>
              <span class="home-journal__span-28">{{ $j->title }}</span>
              <span class="home-journal__span-29">{{ trans_choice('aurelle.journal.minutes', $j->minutes(), ['count' => $j->minutes()]) }}</span>
            </span>
          </div>
          <span class="home-journal__span-30"><svg class="home-journal__svg-31" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endif
