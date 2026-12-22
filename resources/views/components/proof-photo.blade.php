@props(['proof', 'reportable' => false])
@php([$reviewText, $reviewTone] = $proof->reviewLabel())
@php($unchanged = $proof->isUnchanged())
<figure class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    <a href="{{ $proof->imageUrl() }}" target="_blank" rel="noopener">
        <img src="{{ $proof->imageUrl() }}" alt="Proof photo: {{ $proof->description }}"
             class="h-52 w-full bg-slate-100 object-cover" loading="lazy">
    </a>
    <figcaption class="space-y-2 p-4 text-sm">
        <p class="break-words text-slate-800">{{ $proof->description }}</p>
        <p class="text-xs text-slate-500">Received {{ $proof->uploaded_at?->format('d M Y, h:i A') }}</p>
        <x-status-pill :tone="$reviewTone">{{ $reviewText }}</x-status-pill>
        @if ($unchanged === true)
            <x-status-pill>File unchanged since upload</x-status-pill>
        @elseif ($unchanged === false)
            <x-status-pill tone="red">File changed or missing</x-status-pill>
        @else
            <x-status-pill tone="slate">Uploaded before file checks</x-status-pill>
        @endif
        @if ($proof->file_hash)
            <p class="break-all font-mono text-[11px] text-slate-400" title="{{ $proof->file_hash }}">
                Fingerprint {{ substr($proof->file_hash, 0, 16) }}…
            </p>
        @endif
        @if ($reportable && auth()->user()?->role === 'Donor')
            @if ($proof->reports()->where('user_id', auth()->id())->exists())
                <p class="text-xs text-slate-500">You reported this photo.</p>
            @else
                <details class="border-t border-slate-100 pt-2">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-600 hover:text-red-700">Report this photo</summary>
                    <form method="POST" action="{{ route('proofs.report', $proof) }}" class="mt-2 space-y-2">
                        @csrf
                        <textarea name="reason" rows="2" required minlength="5" maxlength="1000" aria-label="Why this photo looks suspicious"
                                  placeholder="Why does it look suspicious?" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                        <button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50">Send report</button>
                    </form>
                </details>
            @endif
        @endif
    </figcaption>
</figure>
