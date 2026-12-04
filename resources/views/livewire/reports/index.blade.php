<x-page :title="__('Reports')">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($types as $slug => $title)
            <a href="{{ route('reports.show', $slug) }}" wire:navigate class="card p-6 hover:ring-indigo-400 transition">
                <h3 class="font-semibold text-lg">{{ __($title) }}</h3>
                <p class="text-sm text-gray-500 mt-1">{{ __($descriptions[$slug]) }}</p>
                <p class="mt-3 text-xs text-indigo-600">{{ __('Open report') }} →</p>
            </a>
        @endforeach
    </div>
</x-page>
