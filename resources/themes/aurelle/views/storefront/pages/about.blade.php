{{-- About Us: intro; the first section ("Title | words in italics" + text) beside two
     pictures (Content → Pages → Pictures); a section of "Number | label" lines as the stats; a
     section of "Title | detail" lines as the four values; the last section as the closing call. --}}
@php
    $story = $sections[0] ?? null;
    $stats = collect($sections)->first(fn ($s) => count($s['lines']) === 3 && $s !== $story);
    $values = collect($sections)->first(fn ($s) => count($s['lines']) >= 4);
    $closing = collect($sections)->last(fn ($s) => $s !== $story && $s !== $stats && $s !== $values);
    $icons = ['<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z"></path><path d="M2 21c0-3 1.9-5.4 5.1-6C9.5 14.5 12 13 13 12"></path>', '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path>', '<path d="M10 2v7.31M14 9.3V1.99M8.5 2h7M14 9.3a6.5 6.5 0 1 1-4 0"></path>', '<circle cx="12" cy="12" r="10"></circle><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>'];
    $valueNums = [[34, 35, 36, 37, 38], [39, 40, 41, 42, 43], [44, 45, 46, 47, 48], [49, 50, 51, 52, 53]];
    $statNums = [[24, 25, 26], [27, 28, 29], [30, 31, 32]];
@endphp
<main class="about-us-section" data-screen-label="About Us">
  <div class="about-us__div-2"><a class="about-us__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.about_us.home') }}</a><span>/</span><span class="about-us__span-4">{{ $page->title }}</span></div>
  <div class="about-us__div-5">
    <div class="about-us__div-6" data-glow="1"></div>
    <div class="about-us__div-7">
      @if ($page->eyebrow)<div class="about-us__div-8"><span class="about-us__span-9"></span>{{ $page->eyebrow }}</div>@endif
      <h1 class="about-us__h-10">{{ $heading[0] }} @if ($heading[1])<em class="about-us__em-11">{{ $heading[1] }}</em>@endif</h1>
      @if ($page->intro)<p class="about-us__p-12">{{ \App\Support\RichText::text((string) $page->intro) }}</p>@endif
    </div>
  </div>
  @if ($story)
    @php [$h, $em] = \App\Support\Themes\Aurelle::pair($story['title']); @endphp
    <div class="about-us__div-13">
      <div class="about-us__div-14">
        <div class="about-us__div-15"><div class="about-us__div-16" data-parallax="0.06" @if (isset($pictures[0])) style="background-image:{{ \App\Support\Themes\Aurelle::bg($pictures[0]) }}" @endif></div></div>
        <div class="about-us__div-17"><div class="about-us__div-18" data-parallax="-0.08" @if (isset($pictures[1])) style="background-image:{{ \App\Support\Themes\Aurelle::bg($pictures[1]) }}" @endif></div></div>
      </div>
      <div class="about-us__div-19">
        @if ($h)<h2 class="about-us__h-20">{{ $h }} @if ($em)<em class="about-us__em-21">{{ $em }}</em>@endif</h2>@endif
        <div class="about-us__p-22 au-rich">{!! $story['html'] !!}</div>
        @if ($stats)
          <div class="about-us__div-23">
            @foreach ($stats['lines'] as $k => $line)
              @php [$num, $lab] = \App\Support\Themes\Aurelle::pair($line); [$box, $n1, $n2] = $statNums[$k]; @endphp
              <div class="about-us__div-{{ $box }}"><span class="about-us__span-{{ $n1 }}">{{ $num }}</span><span class="about-us__span-{{ $n2 }}">{{ $lab }}</span></div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  @endif
  @if ($values)
    <div class="about-us__div-33">
      @foreach (array_slice($values['lines'], 0, 4) as $k => $line)
        @php [$t, $d] = \App\Support\Themes\Aurelle::pair($line); [$box, $ic, $svg, $tt, $dd] = $valueNums[$k]; @endphp
        <div class="about-us__div-{{ $box }}" data-reveal="1" data-reveal-delay="{{ $k * 100 }}"><span class="about-us__span-{{ $ic }}"><svg class="about-us__svg-{{ $svg }}" viewBox="0 0 24 24">{!! $icons[$k] !!}</svg></span><span class="about-us__span-{{ $tt }}">{{ $t }}</span><span class="about-us__span-{{ $dd }}">{{ $d }}</span></div>
      @endforeach
    </div>
  @endif
  <div class="about-us__div-54"><span class="about-us__span-55">{{ $closing['title'] ?? __('aurelle.about_us.ready_to_find_your') }}</span><a class="about-us__button-56" data-btn href="{{ store_route('shop') }}">{{ __('aurelle.about_us.start_shopping') }}<span class="about-us__span-57"><svg class="about-us__svg-58" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a></div>
</main>
