{{-- Elo ranking, top coupons and AI coupon of the day shown below the prediction desk. --}}
<section class="shell mb-24 mt-4 grid gap-3 lg:grid-cols-3" aria-label="{{ __('Rankings and coupons') }}">
    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
        <h2 class="font-display text-base font-bold text-[#f7f5ee]">{{ __('Elo ranking') }}</h2>
        <p class="mt-0.5 text-[10px] text-slate-500">{{ __('Ranked by Elo from settled manual coupons. Minimum :count settled.', ['count' => \App\Services\Coupon\CouponLeaderboardService::MIN_SETTLED]) }}</p>

        <ol class="mt-3 space-y-2">
            @forelse ($leaderboard as $entry)
                <li class="flex items-center justify-between gap-2 rounded-lg bg-black/20 px-3 py-2">
                    <span class="flex items-center gap-2 text-[11px] text-[#f7f5ee]">
                        <span class="w-4 font-bold text-[#e4c98f]">{{ $loop->iteration }}</span>
                        {{ $entry['name'] }}
                    </span>
                    <span class="text-right text-[10px] text-slate-400">
                        <span class="font-bold text-[#f7f5ee]">{{ $entry['elo'] }}</span>
                        · {{ __(':won won / :lost lost', ['won' => $entry['won'], 'lost' => $entry['lost']]) }}
                    </span>
                </li>
            @empty
                <li class="text-[11px] text-slate-500">{{ __('Not enough settled coupons yet.') }}</li>
            @endforelse
        </ol>
    </div>

    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
        <h2 class="font-display text-base font-bold text-[#f7f5ee]">{{ __('Top winning coupons') }}</h2>

        <ul class="mt-3 space-y-2">
            @forelse ($topWonCoupons as $coupon)
                <li class="rounded-lg bg-black/20 px-3 py-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="truncate text-[11px] font-semibold text-[#f7f5ee]">{{ $coupon->title }}</p>
                        <span class="shrink-0 text-[11px] font-bold tabular text-[#e4c98f]">{{ number_format((float) $coupon->total_odds, 2) }}</span>
                    </div>
                    <p class="mt-0.5 text-[10px] text-slate-500">{{ $coupon->user?->name ?? __('Member') }} · {{ __(':count selections', ['count' => $coupon->items->count()]) }}</p>
                </li>
            @empty
                <li class="text-[11px] text-slate-500">{{ __('No winning manual coupons yet.') }}</li>
            @endforelse
        </ul>
    </div>

    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
        <h2 class="font-display text-base font-bold text-[#f7f5ee]">{{ __('AI coupon of the day') }}</h2>

        @if ($aiCouponOfTheDay)
            <div class="mt-3 rounded-lg bg-black/20 px-3 py-2.5">
                <p class="text-[12px] font-semibold text-[#f7f5ee]">{{ $aiCouponOfTheDay['coupon']->title }}</p>
                <div class="mt-2 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('Success probability') }}</span>
                    <span class="font-bold tabular text-[#e4c98f]">{{ number_format($aiCouponOfTheDay['probability'], 1) }}%</span>
                </div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('Total odds') }}</span>
                    <span class="font-bold tabular text-[#f7f5ee]">{{ number_format((float) $aiCouponOfTheDay['coupon']->total_odds, 2) }}</span>
                </div>
            </div>
        @else
            <p class="mt-3 text-[11px] text-slate-500">{{ __('No approved AI coupon for today yet.') }}</p>
        @endif
    </div>
</section>
