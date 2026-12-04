<x-page :title="__('API tokens')" width="max-w-4xl">
    <div class="card p-5 space-y-4">
        <p class="text-sm text-gray-500">{{ __('Tokens let scripts, scanners or mobile apps call the REST API as you. Send the token as:') }} <code class="bg-gray-100 px-1 rounded" dir="ltr">Authorization: Bearer &lt;token&gt;</code></p>
        <form wire:submit="create" class="flex gap-3 items-start">
            <div class="flex-1"><input wire:model="name" type="text" class="input" placeholder="{{ __('Token name, e.g. Handheld scanner') }}">@error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror</div>
            <button type="submit" class="btn-primary">{{ __('Create token') }}</button>
        </form>
        @if ($plainToken)
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-sm">
                <p class="font-medium mb-1">{{ __('Copy your new token now. It will not be shown again.') }}</p>
                <code class="block break-all select-all bg-white p-2 rounded border" dir="ltr">{{ $plainToken }}</code>
            </div>
        @endif
    </div>
    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Name') }}</th><th class="th">{{ __('Created') }}</th><th class="th">{{ __('Last used') }}</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($tokens as $t)
                    <tr><td class="td font-medium">{{ $t->name }}</td><td class="td">{{ $t->created_at->format('Y-m-d H:i') }}</td><td class="td">{{ $t->last_used_at?->diffForHumans() ?? __('Never') }}</td>
                        <td class="td text-end"><button wire:click="revoke({{ $t->id }})" wire:confirm="{{ __('Are you sure?') }}" class="text-red-600 hover:underline">{{ __('Revoke') }}</button></td></tr>
                @empty
                    <tr><td colspan="4" class="td text-center text-gray-500 py-6">{{ __('No tokens yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-page>
