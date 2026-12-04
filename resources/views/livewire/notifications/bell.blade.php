<div x-data="{ open: false }" class="relative" wire:poll.60s>
    <button type="button" @click="open = ! open" class="relative p-2 rounded-lg text-gray-500 hover:bg-gray-100" aria-label="{{ __('Notifications') }}">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
        @if ($unread > 0)<span class="absolute top-0.5 end-0.5 min-w-4 h-4 px-1 rounded-full bg-red-600 text-white text-[10px] leading-4 text-center">{{ $unread }}</span>@endif
    </button>
    <div x-show="open" x-cloak @click.outside="open = false" class="absolute end-0 mt-2 w-80 z-50 card shadow-lg overflow-hidden">
        <div class="px-4 py-2 border-b flex justify-between items-center">
            <span class="font-semibold text-sm">{{ __('Notifications') }}</span>
            @if ($unread > 0)<button wire:click="markAllRead" class="text-xs link">{{ __('Mark all as read') }}</button>@endif
        </div>
        <div class="max-h-80 overflow-y-auto divide-y">
            @forelse ($items as $n)
                <a href="{{ $n->data['url'] ?? '#' }}" wire:click="markRead('{{ $n->id }}')" class="block px-4 py-3 text-sm hover:bg-gray-50 {{ $n->read_at ? 'text-gray-500' : 'bg-indigo-50/50 text-gray-800' }}">
                    {{ $n->data['message'] ?? '' }}
                    <span class="block text-xs text-gray-400 mt-0.5">{{ $n->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-4 py-6 text-sm text-center text-gray-500">{{ __('No notifications.') }}</p>
            @endforelse
        </div>
    </div>
</div>
