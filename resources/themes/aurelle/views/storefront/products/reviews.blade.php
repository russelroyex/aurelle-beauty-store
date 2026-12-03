{{-- Product reviews (the design's Reviews block): average, spread, the newest reviews and the
     form. Signed-in customers write a review (moderated: Marketing → Reviews). --}}
@php use App\Support\Themes\AurelleProduct as AP; $count = (int) $product->rating_count; @endphp
<section class="product-detail__section-68" id="reviews">
  <div class="product-detail__div-69">
    <h2 class="product-detail__h-70">{{ __('aurelle.product_detail.reviews') }}</h2>
    @if ($count)
      <div class="product-detail__div-71"><span class="product-detail__span-72">{{ number_format((float) $product->rating_average, 1) }}</span><span class="product-detail__span-73" aria-hidden="true">{{ \App\Support\Themes\AurelleCards::stars((float) $product->rating_average) }}</span></div>
      <div class="product-detail__div-74">{{ trans_choice('aurelle.product_detail.based_on_reviewsstr_verified', $count, ['reviewsStr' => number_format($count)]) }}</div>
      <div class="product-detail__div-75">
        @foreach (AP::spread($product) as $r)
          <div class="product-detail__div-76"><span class="product-detail__span-77">{{ $r['s'] }}</span><div class="product-detail__div-78"><div class="product-detail__div-79" style="width:{{ $r['w'] }}"></div></div><span class="product-detail__span-80">{{ $r['w'] }}</span></div>
        @endforeach
      </div>
    @else
      <div class="product-detail__div-74">{{ __('aurelle.product_detail.be_the_first') }}</div>
    @endif
    @if (! $customer)
      <a class="product-detail__button-81" data-btn href="{{ store_route('login') }}?redirect={{ urlencode(request()->path()) }}">{{ __('aurelle.product_detail.sign_in_to_review') }}</a>
    @elseif ($mine)
      <div class="product-detail__div-74">{{ $mine->status === 'approved' ? __('store.reviews.yours_live') : __('store.reviews.yours_pending') }}</div>
    @else
      <button class="product-detail__button-81" type="button" data-toggle="#review-form" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}">{{ __('aurelle.product_detail.write_a_review') }}</button>
    @endif
  </div>
  <div class="product-detail__div-82">
    @if ($customer && ! $mine)
      <form id="review-form" class="product-detail__div-83 au-form" method="POST" action="{{ store_route('reviews.store', ['slug' => $product->slug]) }}" enctype="multipart/form-data" @unless ($errors->any()) hidden @endunless>
        @csrf
        <fieldset class="au-stars">
          <legend class="product-detail__div-87">{{ __('store.reviews.rating') }}</legend>
          @for ($i = 5; $i >= 1; $i--)
            <input type="radio" id="rate-{{ $i }}" name="rating" value="{{ $i }}" @checked(old('rating') == $i) required><label for="rate-{{ $i }}" title="{{ trans_choice('store.reviews.star_choice', $i, ['count' => $i]) }}">★<span class="au-sr">{{ trans_choice('store.reviews.star_choice', $i, ['count' => $i]) }}</span></label>
          @endfor
        </fieldset>
        @error('rating')<p class="au-error">{{ $message }}</p>@enderror
        <label class="au-label" for="review-title">{{ __('store.reviews.review_title') }}</label>
        <input id="review-title" class="au-input" name="title" value="{{ old('title') }}" maxlength="120">
        <label class="au-label" for="review-body">{{ __('store.reviews.body') }}</label>
        <textarea id="review-body" class="au-input" name="body" rows="4" required minlength="10" maxlength="2000">{{ old('body') }}</textarea>
        @error('body')<p class="au-error">{{ $message }}</p>@enderror
        <label class="au-label" for="review-photos">{{ __('store.reviews.photos') }} <span class="au-muted">({{ __('store.common.optional') }})</span></label>
        <input id="review-photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp">
        @error('photos')<p class="au-error">{{ $message }}</p>@enderror
        @error('photos.*')<p class="au-error">{{ $message }}</p>@enderror
        <button class="product-detail__button-81" type="submit">{{ __('store.reviews.submit') }}</button>
        <p class="product-detail__div-89">{{ __('store.reviews.moderated') }}</p>
      </form>
    @endif
    @forelse ($reviews as $r)
      <div class="product-detail__div-83">
        <div class="product-detail__div-84"><span class="product-detail__span-85" aria-label="{{ trans_choice('store.reviews.star_choice', $r->rating, ['count' => $r->rating]) }}">{{ \App\Support\Themes\AurelleCards::stars((float) $r->rating) }}</span><span class="product-detail__span-86">{{ $r->created_at->translatedFormat('M j, Y') }}</span></div>
        @if ($r->title)<div class="product-detail__div-87">{{ $r->title }}</div>@endif
        <p class="product-detail__p-88" @if ($r->locale !== app()->getLocale()) lang="{{ $r->locale }}" dir="{{ $r->locale === 'ar' ? 'rtl' : 'ltr' }}" @endif>{{ $r->body }}</p>
        @if ($r->photos->isNotEmpty())
          <div class="au-review-photos">@foreach ($r->photos as $photo)<img src="{{ $photo->url('small') }}" alt="" loading="lazy" width="72" height="72">@endforeach</div>
        @endif
        <div class="product-detail__div-89">{{ $r->name }} @if ($r->verified_purchase)<span class="product-detail__span-90">{{ __('aurelle.product_detail.verified_buyer') }}</span>@endif</div>
      </div>
    @empty
      <div class="product-detail__div-83"><p class="product-detail__p-88">{{ __('aurelle.product_detail.no_reviews_text') }}</p></div>
    @endforelse
  </div>
</section>
