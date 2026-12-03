{{-- Contact: the design's Contact screen. The four ways to reach the store come from Settings →
     Store details (WhatsApp, email) and → Customer accounts (live chat, video call); one that is
     not set is left out. The form sends to the store's email (Content → Pages → "Show contact
     form"). The design's map is the page's first picture (no third-party map is loaded); the
     studio card reads the store address and phone and the "studio" section's first line. --}}
@php
    $c = \App\Support\Themes\AurelleChrome::data()['contact'];
    $wa = $c['whatsapp'] ? 'https://wa.me/'.preg_replace('/\D/', '', $c['whatsapp']) : null;
    $channels = array_values(array_filter([
        $c['chat'] ? [18, 'chat', __('aurelle.contact.live_chat'), __('aurelle.contact.avg_reply_in_2'), __('aurelle.contact.start_chat'), $c['chat'], '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>'] : null,
        $wa ? [28, 'wa', __('aurelle.contact.whatsapp'), $c['whatsapp'], __('aurelle.contact.message_us'), $wa, '<path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21"></path><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"></path>'] : null,
        $c['email'] ? [38, 'mail', __('aurelle.contact.email'), $c['email'], __('aurelle.contact.send_email'), 'mailto:'.$c['email'], '<rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="m22 7-10 6L2 7"></path>'] : null,
        $c['video'] ? [48, 'video', __('aurelle.contact.video_consult'), __('aurelle.contact.free_15_min_session'), __('aurelle.contact.book_now'), $c['video'], '<path d="m16 13 5.2 3.1a.5.5 0 0 0 .8-.4V8.3a.5.5 0 0 0-.8-.4L16 11"></path><rect x="2" y="6" width="14" height="12" rx="2"></rect>'] : null,
    ]));
    $studio = collect($sections)->first(fn ($s) => $s['title'] !== '' && count($s['lines']) <= 2);
    $faqs = collect($sections)->first(fn ($s) => count($s['lines']) >= 2 && str_contains($s['lines'][0], '|'));
    $topics = [__('aurelle.contact.topic_order'), __('aurelle.contact.topic_product'), __('aurelle.contact.topic_returns'), __('aurelle.contact.topic_other')];
    $faqUrl = \App\Models\Page::query()->where('slug', 'faq')->where('is_active', true)->exists() ? store_route('pages.show', ['slug' => 'faq']) : null;
@endphp
<main class="contact-section" data-screen-label="Contact">
  <div class="contact__div-2"><a class="contact__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.contact.home') }}</a><span>/</span><span class="contact__span-4">{{ $page->title }}</span></div>
  <div class="contact__div-5">
    <div class="contact__div-6" data-parallax="0.1" @if (isset($pictures[1])) style="background-image:{{ \App\Support\Themes\Aurelle::bg($pictures[1]) }}" @endif></div>
    <div class="contact__div-7"></div>
    <div class="contact__div-8" data-glow="1"></div>
    <div class="contact__div-9">
      @if ($page->eyebrow)<span class="contact__span-10" data-intro="1"><span class="contact__span-11"><span class="contact__span-12" data-pulse="1"></span><span class="contact__span-13"></span></span>{{ $page->eyebrow }}</span>@endif
      <h1 class="contact__h-14" data-intro="2">{{ $heading[0] }} @if ($heading[1])<em class="contact__em-15">{{ $heading[1] }}</em>@endif</h1>
      @if ($page->intro)<p class="contact__p-16" data-intro="3">{{ \App\Support\RichText::text((string) $page->intro) }}</p>@endif
    </div>
  </div>
  @if ($channels)
    <div class="contact__div-17">
      @foreach ($channels as $k => [$n, $key, $t, $d, $cta, $url, $icon])
        <a class="contact__button-{{ $n }}" data-btn href="{{ $url }}" @if (! str_starts_with($url, 'mailto:')) target="_blank" rel="noopener" @endif data-reveal="1" data-reveal-delay="{{ $k * 90 }}">
          <span class="contact__span-{{ $n + 1 }}"><span class="contact__span-{{ $n + 2 }}"><svg class="contact__svg-{{ $n + 3 }}" viewBox="0 0 24 24">{!! $icon !!}</svg></span><span class="contact__span-{{ $n + 4 }}"><svg class="contact__svg-{{ $n + 5 }}" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"></path></svg></span></span>
          <span class="contact__span-{{ $n + 6 }}"><span class="contact__span-{{ $n + 7 }}">{{ $t }}</span><span class="contact__span-{{ $n + 8 }}" dir="auto">{{ $d }}</span></span>
          <span class="contact__span-{{ $n + 9 }}">{{ $cta }}</span>
        </a>
      @endforeach
    </div>
  @endif

  <div class="contact__div-58">
    <div class="contact__div-59">
      <div class="contact__div-60"><span class="contact__span-61">{{ __('aurelle.contact.send_a_message') }}</span><h2 class="contact__h-62">{{ __('aurelle.contact.how_can_we_help') }}</h2></div>
      @if (session('contact_sent'))
        <div class="contact__div-86" data-pop="1" role="status"><span class="contact__span-87"><svg class="contact__svg-88" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"></path></svg></span><span class="contact__span-89">{{ __('aurelle.contact.message_sent') }}</span><span class="contact__span-90">{{ __('aurelle.contact.thank_you_a_beauty') }}</span></div>
      @elseif ($page->show_contact_form)
        @include('storefront.pages.contact-form', ['topics' => $topics])
      @endif
    </div>

    <div class="contact__div-91">
      <div class="contact__iframe-92 au-map" role="img" aria-label="{{ __('aurelle.contact.aurelle_studio_map') }}" @if (isset($pictures[0])) style="background-image:{{ \App\Support\Themes\Aurelle::bg($pictures[0]) }}" @endif></div>
      @if ($address = settings()->trans('general.address'))
        <div class="contact__div-96" data-pop="1">
          <div class="contact__div-97"><span class="contact__span-98"><svg class="contact__svg-99" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg></span><span class="contact__span-100"><span class="contact__span-101">{{ $studio['title'] ?? settings()->trans('general.store_name') }}</span><span class="contact__span-102">{{ settings()->trans('general.store_name') }}</span></span></div>
          <div class="contact__div-103">
            <span class="contact__span-104"><span class="contact__span-105"><svg class="contact__svg-106" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg></span>{{ $address }}</span>
            @if ($studio['lines'][0] ?? null)<span class="contact__span-107"><span class="contact__span-108"><svg class="contact__svg-109" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg></span>{{ $studio['lines'][0] }}</span>@endif
            @if ($c['phone'])<span class="contact__span-110"><span class="contact__span-111"><svg class="contact__svg-112" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></span><a href="tel:{{ preg_replace('/[^\d+]/', '', $c['phone']) }}" dir="ltr">{{ $c['phone'] }}</a></span>@endif
          </div>
          <a class="contact__a-113" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($address) }}" target="_blank" rel="noopener">{{ __('aurelle.contact.get_directions') }}<svg class="contact__svg-114" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"></path></svg></a>
        </div>
      @endif
    </div>
  </div>

  @if ($faqs)
    <div class="contact__div-115">
      <div class="contact__div-116"><span class="contact__span-117">{{ $faqs['title'] ?: __('aurelle.contact.quick_answers') }}</span><span class="contact__span-118">{{ __('aurelle.contact.most_questions_are_solved') }}</span></div>
      @foreach ($faqs['lines'] as $line)
        @php [$q, $a] = \App\Support\Themes\Aurelle::pair($line); @endphp
        <details class="contact__button-119 au-qa"><summary>{{ $q }}<svg class="contact__svg-120" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"></path></svg></summary><p class="au-p">{{ $a }}</p></details>
      @endforeach
      @if ($faqUrl)<a class="au-link" href="{{ $faqUrl }}">{{ __('aurelle.contact.all_answers') }} →</a>@endif
    </div>
  @endif
</main>
