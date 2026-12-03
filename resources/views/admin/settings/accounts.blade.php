@extends('admin.settings.layout')

@section('title', __('admin.accounts.title'))

@section('settings')
    <x-admin.page-header :title="__('admin.accounts.title')" :back="route('admin.settings.index')" />

    <form method="POST" action="{{ route('admin.settings.accounts.update') }}" x-data="{ dirty: false }" @change="dirty = true" class="space-y-8">
        @csrf @method('PUT')

        <x-admin.form-section :title="__('admin.accounts.google_title')" :description="__('admin.accounts.google_text')">
            <x-admin.toggle name="google_enabled" :label="__('admin.accounts.google_enabled')" :checked="old('google_enabled', $accounts['google_enabled'] ?? false)" />
            <x-admin.field-error name="google_enabled" />
            <div class="space-y-1.5"><p class="text-sm font-medium">{{ __('admin.accounts.redirect') }}</p><code class="block truncate rounded-lg border border-line bg-canvas px-3 py-2 text-[13px]" dir="ltr">{{ $googleCallback }}</code></div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.accounts.apple_title')" :description="__('admin.accounts.apple_text')">
            <x-admin.toggle name="apple_enabled" :label="__('admin.accounts.apple_enabled')" :checked="old('apple_enabled', $accounts['apple_enabled'] ?? false)" />
            <x-admin.field-error name="apple_enabled" />
            <div class="space-y-1.5"><p class="text-sm font-medium">{{ __('admin.accounts.return') }}</p><code class="block truncate rounded-lg border border-line bg-canvas px-3 py-2 text-[13px]" dir="ltr">{{ $appleCallback }}</code></div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.accounts.contact_title')" :description="__('admin.accounts.contact_text')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="live_chat_url" type="url" :label="__('admin.accounts.live_chat_url')" :value="old('live_chat_url', $contact['live_chat_url'] ?? '')" :help="__('admin.accounts.live_chat_help')" dir="ltr" placeholder="https://" />
                <x-admin.input name="video_url" type="url" :label="__('admin.accounts.video_url')" :value="old('video_url', $contact['video_url'] ?? '')" :help="__('admin.accounts.video_help')" dir="ltr" placeholder="https://" />
            </div>
            <x-admin.translatable-input name="reply_note" :label="__('admin.accounts.reply_note')" :values="(array) ($contact['reply_note'] ?? [])" maxlength="60" />
            <p class="text-[13px] text-muted">{{ __('admin.accounts.whatsapp_note') }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="youtube_url" type="url" :label="__('admin.accounts.youtube_url')" :value="old('youtube_url', $contact['youtube_url'] ?? '')" dir="ltr" placeholder="https://" />
                <x-admin.input name="pinterest_url" type="url" :label="__('admin.accounts.pinterest_url')" :value="old('pinterest_url', $contact['pinterest_url'] ?? '')" dir="ltr" placeholder="https://" />
            </div>
        </x-admin.form-section>

        @include('admin.settings._save-bar')
    </form>

    @foreach (['google' => ['client_id', 'client_secret'], 'apple' => ['client_id', 'team_id', 'key_id']] as $provider => $fields)
        <x-admin.form-section :title="__('admin.accounts.'.$provider.'_keys')" :description="__('admin.accounts.'.$provider.'_keys_text')" class="mt-8">
            <form method="POST" action="{{ route('admin.settings.credentials.update', $provider) }}" class="space-y-4">
                @csrf @method('PUT')
                @foreach ($fields as $field)
                    @include('admin.settings.partials.credential-field', ['group' => $provider, 'field' => $field, 'label' => __('admin.accounts.fields.'.$field)])
                @endforeach
                @if ($provider === 'apple')
                    @php $saved = app(\App\Services\Settings\Credentials::class)->display('apple', 'private_key'); @endphp
                    <div>
                        <label for="apple-private-key" class="mb-1 flex items-center justify-between text-[13px] font-medium"><span>{{ __('admin.accounts.fields.private_key') }}</span>@if ($saved)<x-admin.badge tone="success" dot="full">{{ __('admin.credentials.saved_badge') }}</x-admin.badge>@endif</label>
                        <textarea id="apple-private-key" name="private_key" rows="4" dir="ltr" class="admin-field font-mono text-[12px]" placeholder="-----BEGIN PRIVATE KEY-----"></textarea>
                        @error('private_key')<p class="mt-1 text-xs text-danger-600">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4"><x-admin.button>{{ __('admin.credentials.save') }}</x-admin.button></div>
            </form>
        </x-admin.form-section>
    @endforeach
@endsection
