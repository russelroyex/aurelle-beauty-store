{{-- UPS account (separate form: keys are saved on their own, encrypted). --}}
<x-admin.form-section :title="__('admin.credentials.ups_title')" :description="__('admin.credentials.ups_text')" class="mt-8" id="ups-account">
    <form method="POST" action="{{ route('admin.settings.credentials.update', 'ups') }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label for="ups-mode" class="mb-1 block text-[13px] font-medium">{{ __('admin.credentials.mode') }}</label>
            <select id="ups-mode" name="mode" class="admin-field max-w-xs">
                @foreach (['test', 'live'] as $mode)<option value="{{ $mode }}" @selected(($values['ups_mode'] ?? 'test') === $mode)>{{ __('admin.credentials.ups_modes.'.$mode) }}</option>@endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            @include('admin.settings.partials.credential-field', ['group' => 'ups', 'field' => 'account_number', 'label' => __('admin.credentials.ups_account_number'), 'placeholder' => 'A1B2C3'])
            @include('admin.settings.partials.credential-field', ['group' => 'ups', 'field' => 'client_id', 'label' => __('admin.credentials.ups_client_id'), 'placeholder' => ''])
            @include('admin.settings.partials.credential-field', ['group' => 'ups', 'field' => 'client_secret', 'label' => __('admin.credentials.ups_client_secret'), 'placeholder' => ''])
        </div>
        <p class="text-xs text-muted">{{ __('admin.credentials.ups_help') }}</p>
        <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4"><x-admin.button>{{ __('admin.credentials.save') }}</x-admin.button></div>
    </form>
    @if ($ups->isConfigured())
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.settings.credentials.test', 'ups') }}">@csrf<x-admin.button variant="secondary" icon="circle-check">{{ __('admin.credentials.test') }}</x-admin.button></form>
            <form method="POST" action="{{ route('admin.settings.credentials.forget', 'ups') }}" x-data @submit="if (! confirm(@js(__('admin.credentials.remove_confirm')))) $event.preventDefault()">
                @csrf @method('DELETE')<x-admin.button variant="ghost" class="text-danger-600">{{ __('admin.credentials.remove') }}</x-admin.button>
            </form>
        </div>
    @endif
</x-admin.form-section>
