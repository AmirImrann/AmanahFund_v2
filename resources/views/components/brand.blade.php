@props(['href' => null, 'subtitle' => null])
{{-- The one AmanahFund logo. Use <x-brand /> everywhere instead of typing the name. --}}
<a href="{{ $href ?? route('donor.home') }}" {{ $attributes->merge(['class' => 'inline-block']) }}
   style="font-family:'DM Sans',sans-serif;text-decoration:none;line-height:1.1;">
    <span style="font-size:24px;font-weight:800;color:#087f68;">Amanah<span style="color:#18332b;">Fund.</span></span>
    @if ($subtitle)
        <span style="display:block;margin-top:4px;font-size:12px;font-weight:500;color:#64748b;">{{ $subtitle }}</span>
    @endif
</a>
