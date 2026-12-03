{{-- FAQ: each section of the page is a category (its heading) with "Question | Answer" lines.
     The category pills and the opening answers work in the page (js/pages.js). --}}
@php
    $cats = collect($sections)->filter(fn ($s) => $s['title'] !== '' && $s['lines'] !== [])->values();
    $icons = ['truck', 'box', 'flask', 'card', 'star', 'heart', 'gear'];
    $contact = \App\Models\Page::query()->where('slug', 'contact')->where('is_active', true)->exists() ? store_route('pages.show', ['slug' => 'contact']) : null;
@endphp
<main class="faq-section" data-screen-label="FAQ" data-faq>
  <div class="faq__div-2"><a class="faq__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.faq.home') }}</a><span>/</span><span class="faq__span-4">{{ $page->title }}</span></div>
  <div class="faq__div-5">
    <div class="faq__div-6" data-glow="1"></div>
    <div class="faq__div-7">
      @if ($page->eyebrow)<div class="faq__div-8"><span class="faq__span-9"></span>{{ $page->eyebrow }}</div>@endif
      <h1 class="faq__h-10">{{ $heading[0] }} @if ($heading[1])<em class="faq__em-11">{{ $heading[1] }}</em>@endif</h1>
      @if ($page->intro)<p class="faq__p-12">{{ \App\Support\RichText::text((string) $page->intro) }}</p>@endif
    </div>
  </div>
  <div class="faq__div-13">
    <div class="faq__div-14" role="tablist">
      @foreach ($cats as $k => $c)
        @php $on = $k === 0; @endphp
        <button class="faq__button-15" type="button" role="tab" data-faq-cat="{{ $k }}" aria-selected="{{ $on ? 'true' : 'false' }}" style="border:1px solid {{ $on ? '#222634' : '#E1E8F2' }};background:{{ $on ? '#222634' : '#FFFFFF' }};color:{{ $on ? '#FFFFFF' : '#222634' }}"><span class="faq__span-16" style="background:{{ $on ? '#F2B8C3' : '#F2F5FA' }};color:{{ $on ? '#222634' : '#B5606F' }}"><x-store.icon :name="$icons[$k % 7]" :size="16" /></span>{{ $c['title'] }}</button>
      @endforeach
    </div>
    <div class="faq__div-17">
      @foreach ($cats as $k => $c)
        <div class="au-contents" data-faq-pane="{{ $k }}" @if ($k) hidden @endif>
          @foreach ($c['lines'] as $i => $line)
            @php [$q, $a] = \App\Support\Themes\Aurelle::pair($line); $open = $k === 0 && $i === 0; @endphp
            <div class="faq__div-18" style="border-color:{{ $open ? '#D98C9A' : '#E1E8F2' }}">
              <button class="faq__button-19" type="button" data-faq-q aria-expanded="{{ $open ? 'true' : 'false' }}">{{ $q }}<span class="faq__span-20" style="background:{{ $open ? '#B5606F' : '#F2F5FA' }};color:{{ $open ? '#FFFFFF' : '#222634' }};transform:rotate({{ $open ? '45deg' : '0deg' }})"><svg class="faq__svg-21" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg></span></button>
              <div class="faq__div-22" style="grid-template-rows:{{ $open ? '1fr' : '0fr' }}"><div class="faq__div-23"><p class="faq__p-24">{{ $a }}</p></div></div>
            </div>
          @endforeach
        </div>
      @endforeach
      @if ($contact)
        <div class="faq__div-25"><span class="faq__span-26"><span class="faq__span-27">{{ __('aurelle.faq.still_need_help') }}</span><span class="faq__span-28">{{ __('aurelle.faq.our_advisors_reply_in') }}</span></span><a class="faq__button-29" data-btn href="{{ $contact }}">{{ __('aurelle.faq.contact_us') }}<span class="faq__span-30"><svg class="faq__svg-31" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a></div>
      @endif
    </div>
  </div>
</main>
