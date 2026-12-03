@props(['tab', 'title', 'sub' => ''])
{{-- The design's Login screen: the picture panel (Online Store → Theme content → "Sign-in
     picture") and the form column. $tab: signin | register | other (forgot / reset: no tabs).
     Google and Apple show only when they are set up (Settings → Customer accounts). --}}
@php
    $pic = \App\Support\Themes\AurelleOptions::picture('auth_image_id');
    $social = app(\App\Services\Auth\SocialSignIn::class);
    $providers = Route::has('auth.social') ? array_values(array_filter(['google', 'apple'], fn ($p) => $social->enabled($p))) : [];
    $tabStyle = fn (bool $on) => 'background:'.($on ? '#FFFFFF' : 'transparent').';color:'.($on ? '#222634' : '#5F6579').';box-shadow:'.($on ? '0 6px 16px -8px rgba(60,80,130,.5)' : 'none');
@endphp
<main class="login-section" data-screen-label="Login"><div class="login__div-2">
  <div class="login__div-3">
    <div class="login__div-4" data-kenburns="1" @if ($pic) style="background-image:{{ $pic }}" @endif></div>
    <div class="login__div-5"></div>
    <div class="login__div-6">
      <div class="login__div-7">{{ __('aurelle.login.your_beauty_ritual') }}<br><em class="login__em-8">{{ __('aurelle.login.saved_in_one_place') }}</em></div>
      <div class="login__div-9">
        <span class="login__span-10"><span class="login__span-11"><svg class="login__svg-12" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg></span>{{ __('aurelle.login.save_your_wishlist') }}</span><span class="login__span-13"><span class="login__span-14"><svg class="login__svg-15" viewBox="0 0 24 24"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg></span>{{ __('aurelle.login.track_every_order') }}</span><span class="login__span-16"><span class="login__span-17"><svg class="login__svg-18" viewBox="0 0 24 24"><path d="M12 3l1.9 4.6L19 8.2l-3.8 3.3 1.1 5L12 14l-4.3 2.5 1.1-5L5 8.2l5.1-.6Z"></path></svg></span>{{ __('aurelle.login.earn_glow_points') }}</span><span class="login__span-19"><span class="login__span-20"><svg class="login__svg-21" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg></span>{{ __('aurelle.login.faster_checkout') }}</span>
      </div>
    </div>
  </div>
  <div class="login__div-22">
    @if (in_array($tab, ['signin', 'register'], true))
      <nav class="login__div-23" aria-label="{{ __('aurelle.login.account') }}">
        <a class="login__button-24" data-btn href="{{ store_route('login') }}" style="{{ $tabStyle($tab === 'signin') }}" @if ($tab === 'signin') aria-current="page" @endif>{{ __('aurelle.login.sign_in') }}</a>
        <a class="login__button-24" data-btn href="{{ store_route('register') }}" style="{{ $tabStyle($tab === 'register') }}" @if ($tab === 'register') aria-current="page" @endif>{{ __('aurelle.login.create_account') }}</a>
      </nav>
    @endif
    <div class="login__div-25"><h1 class="login__h-26">{{ $title }}</h1><p class="login__p-27">{{ $sub }}</p></div>
    @if (session('status'))<p class="au-ok" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<p class="au-alert" role="alert">{{ $errors->first() }}</p>@endif
    {{ $slot }}
    @if ($providers && in_array($tab, ['signin', 'register'], true))
      <div class="login__div-37"><span class="login__span-38"></span>{{ __('aurelle.login.or_continue_with') }}<span class="login__span-39"></span></div>
      <div class="login__div-40">
        @if (in_array('google', $providers, true))
          <a class="login__button-41" data-btn href="{{ store_route('auth.social', ['provider' => 'google']) }}"><span class="login__span-42"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.9c2.3-2.1 3.5-5.2 3.5-8.8z"/><path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.7-5H1.3v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.3a12 12 0 0 0 0 10.8z"/><path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 0 0 1.3 6.6l4 3.1c.9-2.9 3.6-4.9 6.7-4.9z"/></svg></span>{{ __('aurelle.login.google') }}</a>
        @endif
        @if (in_array('apple', $providers, true))
          <a class="login__button-43" data-btn href="{{ store_route('auth.social', ['provider' => 'apple']) }}"><span class="login__span-44"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M16.4 12.6c0-2.4 2-3.6 2.1-3.7a4.5 4.5 0 0 0-3.5-1.9c-1.5-.2-2.9.9-3.7.9s-1.9-.9-3.2-.8A4.7 4.7 0 0 0 4.2 9.5c-1.7 3-.4 7.3 1.2 9.7.8 1.2 1.8 2.5 3 2.4 1.2 0 1.7-.8 3.1-.8s1.9.8 3.2.8c1.3 0 2.1-1.2 2.9-2.4.9-1.3 1.3-2.6 1.3-2.7a4.3 4.3 0 0 1-2.5-3.9zM14 5.4a4.3 4.3 0 0 0 1-3.1 4.4 4.4 0 0 0-2.9 1.5 4.1 4.1 0 0 0-1 3 3.6 3.6 0 0 0 2.9-1.4z"/></svg></span>{{ __('aurelle.login.apple') }}</a>
        @endif
      </div>
    @endif
  </div>
</div></main>
