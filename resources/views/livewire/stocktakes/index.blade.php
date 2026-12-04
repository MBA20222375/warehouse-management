<x-page :title="__('Stocktakes (cycle counts)')">
    @if ($canManage)
        <div class="card p-5">
            <h3 class="font-semibold mb-1">{{ __('Start a count') }}</h3>
            <p class="text-sm text-gray-500 mb-4">{{ __('A count sheet is created from the current stock. Enter what you physically count and complete it to post the differences.') }}</p>
            <form wire:submit="start" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <x-field :label="__('Warehouse')" name="warehouse_id"><select wire:model="warehouse_id" class="input">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
                <x-field :label="__('Category (cycle count)')" name="category_id"><select wire:model="category_id" class="input"><option value="">{{ __('All categories') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-field>
                <x-field :label="__('Notes')" name="notes"><input wire:model="notes" type="text" class="input"></x-field>
                <div><button type="submit" class="btn-primary">{{ __('Start count') }}</button></div>
            </form>
        </div>
    @endif
    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Number') }}</th><th class="th">{{ __('Warehouse') }}</th><th class="th">{{ __('Status') }}</th><th class="th text-end">{{ __('Lines') }}</th><th class="th">{{ __('Started') }}</th><th class="th">{{ __('By') }}</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($takes as $t)
                    <tr>
                        <td class="td font-mono"><a href="{{ route('stocktakes.show', $t) }}" wire:navigate class="link">{{ $t->number }}</a></td>
                        <td class="td">{{ $t->warehouse->name }}</td><td class="td"><x-status :value="$t->status" /></td>
                        <td class="td text-end">{{ $t->items_count }}</td><td class="td">{{ $t->created_at->format('Y-m-d H:i') }}</td><td class="td">{{ $t->user->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center text-gray-500 py-8">{{ __('No stocktakes yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $takes->links() }}</div>
    </div>
</x-page>
