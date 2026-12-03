{{-- The contact form (Content → Pages → "Show contact form"), as on the design's Contact screen. --}}
@php $topics ??= [__('aurelle.contact.topic_order'), __('aurelle.contact.topic_product'), __('aurelle.contact.topic_returns'), __('aurelle.contact.topic_other')]; @endphp
@if (session('contact_sent'))
  <div class="contact__div-86" data-pop="1" role="status"><span class="contact__span-87"><svg class="contact__svg-88" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"></path></svg></span><span class="contact__span-89">{{ __('aurelle.contact.message_sent') }}</span><span class="contact__span-90">{{ __('aurelle.contact.thank_you_a_beauty') }}</span></div>
@else
<form class="contact__form-63" method="POST" action="{{ store_route('pages.contact', ['slug' => $page->slug]) }}">
  @csrf
  <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="au-sr" aria-hidden="true">
  @if ($errors->any())<p class="au-alert" role="alert">{{ $errors->first() }}</p>@endif
  <label class="contact__label-64"><span class="contact__span-65">{{ __('aurelle.contact.full_name') }}</span><input class="contact__input-66" name="name" type="text" required maxlength="120" value="{{ old('name', auth('web')->user()?->name) }}" autocomplete="name"></label>
  <label class="contact__label-67"><span class="contact__span-68">{{ __('aurelle.contact.email') }}</span><input class="contact__input-69" name="email" type="email" required maxlength="255" value="{{ old('email', auth('web')->user()?->email) }}" placeholder="{{ __('aurelle.contact.you_example_com') }}" autocomplete="email" dir="ltr"></label>
  <fieldset class="contact__div-70" style="border:0;padding:0;margin:0"><legend class="contact__span-71">{{ __('aurelle.contact.topic') }}</legend><div class="contact__div-72">
    @foreach ($topics as $i => $t)
      <label class="contact__button-73 au-topic"><input type="radio" name="subject" value="{{ $t }}" @checked(old('subject', $topics[0]) === $t)><span>{{ $t }}</span></label>
    @endforeach
  </div></fieldset>
  <label class="contact__label-74"><span class="contact__span-75">{{ __('aurelle.contact.order_number_optional') }}</span><input class="contact__input-76" name="order_number" type="text" maxlength="30" value="{{ old('order_number') }}" placeholder="{{ __('aurelle.contact.order_example') }}" dir="ltr"></label>
  <label class="contact__label-77"><span class="contact__span-78">{{ __('aurelle.contact.message') }}</span><textarea class="contact__textarea-79" name="message" required minlength="10" maxlength="3000" placeholder="{{ __('aurelle.contact.tell_us_a_little') }}" rows="5">{{ old('message') }}</textarea></label>
  <div class="contact__div-80"><span class="contact__span-81"><svg class="contact__svg-82" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg>{{ __('aurelle.contact.we_reply_within_24') }}</span><button class="contact__button-83" type="submit">{{ __('aurelle.contact.send_message') }}<span class="contact__span-84"><svg class="contact__svg-85" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></button></div>
</form>
@endif
