<x-page :title="__('Notifications')">
    <x-slot name="actions">
        @if ($unread)<button wire:click="markAllRead" class="btn-primary"><x-icon name="check" class="h-4 w-4" />{{ __('Mark all as read') }}</button>@endif
        <button wire:click="clearRead" wire:confirm="{{ __('Delete all read notifications?') }}" class="btn-secondary"><x-icon name="trash" class="h-4 w-4" />{{ __('Clear read') }}</button>
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-kpi :label="__('All notifications')" :value="$total" icon="bell" tone="indigo" />
        <x-kpi :label="__('Unread')" :value="$unread" icon="inbox-stack" tone="red" />
        <x-kpi :label="__('Low stock alerts')" :value="$lowStock" icon="exclamation-triangle" tone="amber" />
        <x-kpi :label="__('Expiry alerts')" :value="$expiry" icon="clock" tone="orange" />
    </div>

    <div class="card overflow-hidden">
        <div class="flex border-b border-slate-200 px-4 overflow-x-auto">
            @foreach (['all' => 'All', 'unread' => 'Unread', 'low_stock' => 'Low stock', 'expiry' => 'Expiry'] as $key => $label)
                <button wire:click="$set('filter', '{{ $key }}')" class="tab {{ $filter === $key ? 'tab-active' : '' }}">{{ __($label) }}</button>
            @endforeach
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($items as $n)
                @php
                    $type = $n->data['type'] ?? '';
                    $link = $n->data['url'] ?? '#';
                    // Notifications stored before this fix hold an absolute URL built
                    // without a request host, which pointed at localhost. Keep the path.
                    if (str_starts_with($link, 'http')) {
                        $link = parse_url($link, PHP_URL_PATH) ?: '/';
                    }
                @endphp
                <li wire:key="n-{{ $n->id }}" class="flex items-start gap-4 px-5 py-4 {{ $n->read_at ? '' : 'bg-indigo-50/40' }}">
                    <span class="kpi-tile !h-11 !w-11 {{ $type === 'expiry' ? 'bg-orange-50 text-orange-500' : 'bg-amber-50 text-amber-500' }}"><x-icon :name="$type === 'expiry' ? 'clock' : 'exclamation-triangle'" class="h-5 w-5" /></span>
                    <div class="flex-1 min-w-0">
                        <a href="{{ $link }}" wire:click="markRead('{{ $n->id }}')" class="text-sm font-medium text-slate-800 hover:text-indigo-600">{{ $n->data['message'] ?? '' }}</a>
                        <p class="text-xs text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }} · {{ $n->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    @unless ($n->read_at)<span class="mt-2 h-2 w-2 rounded-full bg-indigo-500"></span>@endunless
                    <x-row-actions>
                        @unless ($n->read_at)<button wire:click="markRead('{{ $n->id }}')" class="icon-btn" title="{{ __('Mark as read') }}"><x-icon name="check" class="h-4 w-4" /></button>@endunless
                        <button wire:click="delete('{{ $n->id }}')" class="icon-btn icon-btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" class="h-4 w-4" /></button>
                    </x-row-actions>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-slate-500">{{ __('No notifications.') }}</li>
            @endforelse
        </ul>
        {{ $items->links() }}
    </div>
</x-page>
