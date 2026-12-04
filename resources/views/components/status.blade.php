@props(['value'])
@php
$colors = [
    'draft' => 'bg-gray-100 text-gray-700', 'ordered' => 'bg-blue-100 text-blue-700', 'confirmed' => 'bg-blue-100 text-blue-700',
    'partial' => 'bg-amber-100 text-amber-700', 'received' => 'bg-green-100 text-green-700', 'dispatched' => 'bg-green-100 text-green-700',
    'completed' => 'bg-green-100 text-green-700', 'cancelled' => 'bg-red-100 text-red-700', 'open' => 'bg-amber-100 text-amber-700',
    'in' => 'bg-green-100 text-green-700', 'out' => 'bg-orange-100 text-orange-700',
];
@endphp
<span class="badge {{ $colors[$value] ?? 'bg-gray-100 text-gray-700' }}">{{ __(ucfirst($value)) }}</span>
