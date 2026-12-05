<x-page :title="$title" width="max-w-6xl">
    @if (count($kpis))
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach ($kpis as $k)
                <x-kpi :label="$k[0]" :value="$k[1]" :unit="$k[2] ?? null" :icon="$k[3] ?? 'cube'" :tone="$k[4] ?? 'indigo'" />
            @endforeach
        </div>
    @endif

    @if ($canManage)
        <div class="card p-5">
            <h3 class="font-semibold mb-4">{{ $editingId ? __('Edit') : __('New') }}</h3>
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
                @foreach ($fields as $key => $f)
                    <x-field :label="$f['label']" :name="'form.'.$key" :hint="$f['hint'] ?? null">
                        @if (($f['type'] ?? 'text') === 'select')
                            <select wire:model="form.{{ $key }}" class="input">
                                <option value="">{{ __('Choose...') }}</option>
                                @foreach ($f['options'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @elseif (($f['type'] ?? 'text') === 'checkbox')
                            <label class="flex items-center gap-2 text-sm py-2"><input wire:model="form.{{ $key }}" type="checkbox" class="rounded border-gray-300"> {{ __('Yes') }}</label>
                        @else
                            <input wire:model="form.{{ $key }}" type="{{ $f['type'] ?? 'text' }}" class="input">
                        @endif
                    </x-field>
                @endforeach
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary">{{ $editingId ? __('Update') : __('Add') }}</button>
                    @if ($editingId)
                        <button type="button" wire:click="cancel" class="btn-secondary">{{ __('Cancel') }}</button>
                    @endif
                </div>
            </form>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="p-4 border-b">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search...') }}" class="input max-w-xs">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach ($columns as [$label])<th class="th">{{ $label }}</th>@endforeach
                        <th class="th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($columns as [$label, $source])
                                <td class="td">{{ $source instanceof \Closure ? $source($row) : data_get($row, $source) }}</td>
                            @endforeach
                            <td class="td text-end whitespace-nowrap">
                                @if ($canManage)
                                    <button wire:click="edit({{ $row->id }})" class="link">{{ __('Edit') }}</button>
                                    <button wire:click="delete({{ $row->id }})" wire:confirm="{{ __('Are you sure?') }}" class="text-red-600 hover:underline ms-3">{{ __('Delete') }}</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="td text-center text-gray-500 py-8">{{ __('Nothing here yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $rows->links() }}</div>
    </div>
</x-page>
