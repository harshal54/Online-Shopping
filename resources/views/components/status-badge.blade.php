@props([
    'status' => 'active',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));
    $styles = match ($normalized) {
        'active', 'in_stock', 'in stock', 'paid', 'delivered', 'completed', 'confirmed' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'low_stock', 'low stock', 'pending', 'processing' => 'bg-amber-100 text-amber-700 border-amber-200',
        'shipped' => 'bg-sky-100 text-sky-700 border-sky-200',
        'inactive', 'out_of_stock', 'out of stock', 'cancelled', 'failed', 'refunded' => 'bg-red-100 text-red-700 border-red-200',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };

    $displayText = $label ?? ucwords(str_replace('_', ' ', (string) $status));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {$styles}"]) }}>
    {{ $displayText }}
</span>

