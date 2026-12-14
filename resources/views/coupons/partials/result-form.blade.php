{{-- Per-selection result form for an approved manual coupon. Coupon result is derived from these. --}}
<div class="grid gap-2 rounded-lg border border-white/[0.06] p-3">
    <form method="POST" action="{{ route('coupons.results', $coupon) }}" class="grid gap-2">
        @csrf
        @foreach ($coupon->items as $item)
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-slate-300">{{ $item->match_label }} · {{ $item->selection }}</span>
                <select name="results[{{ $item->id }}]" class="select h-8 w-auto text-xs" aria-label="{{ __('Result') }}">
                    @foreach (['pending', 'won', 'lost', 'void'] as $status)
                        <option value="{{ $status }}" @selected($item->status->value === $status)>{{ __($status) }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="flex justify-end">
            <button type="submit" class="btn-secondary btn-sm">{{ __('Save results') }}</button>
        </div>
    </form>
</div>
