{{--
    Country, then the emirate (UAE) or a typed state/region, for the base checkout and address
    book. Countries: Settings → Checkout → Countries. $country / $emirate / $region: current values.
--}}
@php
    $countries = \App\Support\Countries::allowed();
    $country = strtoupper((string) ($country ?: array_key_first($countries)));
    $country = array_key_exists($country, $countries) ? $country : array_key_first($countries);
@endphp
<div class="contents" x-data="{ country: @js($country) }">
    <div class="space-y-1.5">
        <label for="country" class="block text-[15px] font-medium">{{ __('store.checkout.country') }}</label>
        <select id="country" name="country" x-model="country" required autocomplete="country" class="store-field @error('country') store-field-error @enderror">
            @foreach ($countries as $code => $name)<option value="{{ $code }}" @selected($country === $code)>{{ $name }}</option>@endforeach
        </select>
        @error('country')<p class="text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div class="space-y-1.5" x-show="country === 'AE'" @if ($country !== 'AE') style="display: none" @endif>
        <label for="emirate" class="block text-[15px] font-medium">{{ __('store.checkout.emirate') }}</label>
        <select id="emirate" name="emirate" autocomplete="address-level1" class="store-field @error('emirate') store-field-error @enderror" x-bind:disabled="country !== 'AE'" x-bind:required="country === 'AE'">
            @foreach (config('store.emirates') as $code)<option value="{{ $code }}" @selected($emirate === $code)>{{ __("store.emirates.{$code}") }}</option>@endforeach
        </select>
        @error('emirate')<p class="text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div class="space-y-1.5" x-show="country !== 'AE'" @if ($country === 'AE') style="display: none" @endif>
        <label for="region" class="block text-[15px] font-medium">{{ __('store.checkout.region') }}</label>
        <input id="region" name="region" type="text" value="{{ $region }}" maxlength="100" autocomplete="address-level1" class="store-field @error('region') store-field-error @enderror" x-bind:disabled="country === 'AE'">
        @error('region')<p class="text-sm text-danger">{{ $message }}</p>@enderror
    </div>
</div>
