@props(['href', 'icon', 'active' => false, 'parent' => false])

<a href="{{ $href }}" @if ($active && ! $parent) aria-current="page" @endif {{ $attributes }}
   @class([
       'flex h-8 items-center gap-2.5 rounded-lg px-2 text-[13px] transition',
       'bg-surface font-semibold text-ink-strong shadow-[0_1px_0_rgba(0,0,0,.05)]' => $active && ! $parent,
       'font-semibold text-ink-strong hover:bg-sidebar-hover' => $active && $parent,
       'font-medium text-ink-soft hover:bg-sidebar-hover hover:text-ink-strong' => ! $active,
   ])>
    <x-icon :name="$icon" @class(['size-4 shrink-0', 'text-ink-strong' => $active, 'text-[#4a4a4a]' => ! $active]) />
    <span class="flex-1 truncate">{{ $slot }}</span>
    {{ $trailing ?? '' }}
</a>
