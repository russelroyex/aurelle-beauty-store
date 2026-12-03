{{-- Policies and any other page: the design's Legal screen. Sections are the page's headings
     (numbered, with a contents list); the other policy pages show as tabs. A page with
     "Show contact form" on gets the form below. --}}
@php
    $tabs = \App\Models\Page::query()->where('is_active', true)->whereIn('slug', ['privacy-policy', 'terms-and-conditions', 'shipping-returns', 'returns', 'cookies'])->orderBy('id')->get();
    $parts = collect($sections)->values()->map(function ($s, $i) {
        return ['n' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), 'h' => $s['title'], 'id' => 's'.($i + 1), 'html' => $s['html']];
    });
    $contact = \App\Models\Page::query()->where('slug', 'contact')->where('is_active', true)->exists() ? store_route('pages.show', ['slug' => 'contact']) : null;
@endphp
<main class="legal-section" data-screen-label="Legal">
  <div class="legal__div-2"><a class="legal__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.legal.home') }}</a><span>/</span><span class="legal__span-4">{{ $page->title }}</span></div>
  <div class="legal__div-5">
    <div class="legal__div-6" data-glow="1"></div>
    <div class="legal__div-7">
      <div class="legal__div-8"><span class="legal__span-9"></span>{{ $page->eyebrow ?: __('aurelle.legal.legal') }}</div>
      <h1 class="legal__h-10">{{ $page->heading ?: $page->title }}</h1>
      @if ($page->intro)<p class="legal__p-11">{{ \App\Support\RichText::text((string) $page->intro) }}</p>@endif
    </div>
    @if ($tabs->count() > 1 && $tabs->contains('id', $page->id))
      <nav class="legal__div-12" aria-label="{{ __('aurelle.legal.legal') }}">
        @foreach ($tabs as $t)
          @php $on = $t->id === $page->id; @endphp
          <a class="legal__button-13" data-btn href="{{ store_route('pages.show', ['slug' => $t->slug]) }}" style="background:{{ $on ? '#222634' : 'transparent' }};color:{{ $on ? '#FFFFFF' : '#222634' }}" @if ($on) aria-current="page" @endif>{{ $t->title }}</a>
        @endforeach
      </nav>
    @endif
  </div>
  <div class="legal__div-14">
    <aside class="sidebar__aside-187">
      <span class="sidebar__span-188">{{ __('aurelle.sidebar.on_this_page') }}</span>
      @foreach ($parts->filter(fn ($p) => $p['h'] !== '') as $t)<a class="sidebar__button-189" data-btn href="#{{ $t['id'] }}"><span class="sidebar__span-190">{{ $t['n'] }}</span>{{ $t['h'] }}</a>@endforeach
      <div class="sidebar__div-191">{{ __('aurelle.sidebar.last_updated') }} <strong class="sidebar__strong-192">{{ $page->updated_at?->translatedFormat('F j, Y') }}</strong></div>
    </aside>
    <article class="sidebar__article-193">
      @foreach ($parts as $sec)
        <section class="sidebar__section-194" id="{{ $sec['id'] }}" data-reveal="1">
          @if ($sec['h'] !== '')<h2 class="sidebar__h-195"><span class="sidebar__span-196">{{ $sec['n'] }}</span>{{ $sec['h'] }}</h2>@endif
          <div class="sidebar__p-197 au-rich au-legal">{!! $sec['html'] !!}</div>
        </section>
      @endforeach
      @if ($page->show_contact_form)
        <section class="sidebar__section-194">@include('storefront.pages.contact-form')</section>
      @endif
      @if ($contact)
        <div class="sidebar__div-201"><span class="sidebar__span-202"><span class="sidebar__span-203">{{ __('aurelle.sidebar.questions_about_this_policy') }}</span>@if ($email = settings()->get('general.store_email'))<span class="sidebar__span-204">{{ __('aurelle.legal.email_us', ['email' => $email]) }}</span>@endif</span><a class="sidebar__button-205" data-btn href="{{ $contact }}">{{ __('aurelle.sidebar.contact_us') }}</a></div>
      @endif
    </article>
  </div>
</main>
