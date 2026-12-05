<div x-data="{ open: false }" class="relative" wire:poll.60s>
    <button type="button" @click="open = ! open" class="icon-btn !border-0 relative" aria-label="{{ __('Notifications') }}">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($unread > 0)<span class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] leading-[18px] text-center font-semibold">{{ $unread }}</span>@endif
    </button>
    <div x-show="open" x-cloak @click.outside="open = false" class="absolute end-0 mt-3 w-80 z-50 card shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b flex justify-between items-center">
            <span class="font-semibold text-sm">{{ __('Notifications') }}</span>
            @if ($unread > 0)<button wire:click="markAllRead" class="text-xs link">{{ __('Mark all as read') }}</button>@endif
        </div>
        <div class="max-h-80 overflow-y-auto divide-y">
            @forelse ($items as $n)
                <a href="{{ $n->data['url'] ?? '#' }}" wire:click="markRead('{{ $n->id }}')" class="block px-4 py-3 text-sm hover:bg-slate-50 {{ $n->read_at ? 'text-slate-500' : 'bg-indigo-50/60 text-slate-800' }}">
                    {{ $n->data['message'] ?? '' }}
                    <span class="block text-xs text-slate-400 mt-0.5">{{ $n->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-4 py-6 text-sm text-center text-slate-500">{{ __('No notifications.') }}</p>
            @endforelse
        </div>
        <a href="{{ route('notifications.index') }}" wire:navigate class="block text-center text-sm link py-2.5 border-t">{{ __('View all notifications') }}</a>
    </div>
</div>
