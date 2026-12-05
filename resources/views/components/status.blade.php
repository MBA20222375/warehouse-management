@props(['value', 'label' => null])
@php
$green = 'bg-emerald-50 text-emerald-700'; $amber = 'bg-amber-50 text-amber-700'; $red = 'bg-red-50 text-red-600'; $blue = 'bg-blue-50 text-blue-700'; $gray = 'bg-slate-100 text-slate-600'; $orange = 'bg-orange-50 text-orange-600'; $purple = 'bg-purple-50 text-purple-700';
$colors = [
    'draft' => $gray, 'ordered' => $blue, 'confirmed' => $blue, 'partial' => $amber, 'received' => $green, 'dispatched' => $green,
    'completed' => $green, 'cancelled' => $red, 'open' => $amber, 'in' => $green, 'out' => $orange, 'active' => $green, 'inactive' => $red,
    'pending' => $amber, 'processing' => $blue, 'paid' => $green, 'unpaid' => $red, 'refunded' => $purple, 'credited' => $purple, 'low' => $amber,
    'in_stock' => $green, 'out_of_stock' => $red, 'sales' => $green, 'purchase' => $orange,
];
$cls = $colors[$value] ?? $gray;
$dot = in_array($value, ['active', 'inactive', 'completed', 'pending', 'processing', 'cancelled', 'paid', 'unpaid'], true);
@endphp
<span class="badge {{ $cls }}">@if ($dot)<i class="h-1.5 w-1.5 rounded-full bg-current"></i>@endif{{ $label ?? __(ucfirst(str_replace('_', ' ', $value))) }}</span>
