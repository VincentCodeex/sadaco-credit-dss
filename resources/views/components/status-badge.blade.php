@props(['status'])

@php
    $raw = is_object($status) && property_exists($status, 'value') ? $status->value : (string) $status;
    $label = ucwords(str_replace('_', ' ', $raw));
    $styles = match (strtolower($raw)) {
        'active', 'approved', 'completed', 'fully_paid', 'paid', 'available', 'low', 'present', 'resolved' => 'bg-teal-600/10 text-teal-700',
        'pending', 'submitted', 'under_verification', 'under_review', 'scheduled', 'assigned', 'in_progress', 'medium', 'identified', 'partial', 'pmes_scheduled' => 'bg-amber-500/15 text-amber-700',
        'rejected', 'overdue', 'defaulted', 'high', 'suspended', 'critical', 'absent', 'incomplete' => 'bg-red-700/10 text-red-700',
        default => 'bg-slate-200/80 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {$styles}"]) }}>
    {{ $label }}
</span>
