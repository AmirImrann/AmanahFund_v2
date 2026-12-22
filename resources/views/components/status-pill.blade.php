@props(['tone' => 'green'])
<span {{ $attributes->merge(['class' => 'inline-flex w-fit items-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold ' . match ($tone) {
    'amber' => 'bg-amber-50 text-amber-800',
    'red' => 'bg-red-50 text-red-700',
    'slate' => 'bg-slate-100 text-slate-600',
    default => 'bg-teal-50 text-teal-800',
}]) }}>{{ $slot }}</span>
