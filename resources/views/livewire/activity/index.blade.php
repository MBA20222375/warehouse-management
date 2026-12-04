<x-page :title="__('Activity log')">
    <div class="flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search...') }}" class="input w-64">
        <select wire:model.live="user" class="input w-48"><option value="">{{ __('All users') }}</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
        <select wire:model.live="event" class="input w-44"><option value="">{{ __('All events') }}</option>@foreach ($events as $e)<option value="{{ $e }}">{{ __(ucfirst($e)) }}</option>@endforeach</select>
    </div>
    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('When') }}</th><th class="th">{{ __('User') }}</th><th class="th">{{ __('Event') }}</th><th class="th">{{ __('Description') }}</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="td whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                        <td class="td">{{ $log->user?->name ?? __('System') }}</td>
                        <td class="td"><span class="badge bg-gray-100 text-gray-700">{{ __(ucfirst($log->event)) }}</span></td>
                        <td class="td">{{ $log->description }}
                            @if ($log->event === 'updated' && $log->properties)
                                <span class="block text-xs text-gray-400">{{ collect($log->properties)->map(fn ($v, $k) => $k.': '.\Illuminate\Support\Str::limit((string) $v, 40))->implode(' · ') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="td text-center text-gray-500 py-8">{{ __('No activity yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $logs->links() }}</div>
    </div>
</x-page>
