@extends('layouts.app')

@section('title', __('Coupons').' — Kuponcu')
@section('description', __('AI-generated coupons and community manual coupons, with tracked success rates.'))

@section('content')
    @php
        $tabs = ['ai' => __('AI coupons'), 'manual' => __('Manual coupons')];
        $rate = $rates[$type->value]['rate'] ?? null;
    @endphp

    <div class="shell py-5">
        <div class="flex flex-wrap items-center justify-between gap-4 brand-band rounded-xl px-5 py-4">
            <div>
                <div class="text-[9px] font-bold uppercase tracking-[0.12em] text-[#9ebbaa]">{{ __('Coupons') }}</div>
                <h1 class="mt-1 font-display text-[26px] font-bold tracking-[-0.03em] text-[#f7f5ee]">{{ $tabs[$type->value] }}</h1>
            </div>
            <a href="{{ route('coupons.create') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-white/20 px-3 py-1.5 text-[10px] font-semibold text-[#d7e8dc] hover:bg-white/10">
                <i data-lucide="plus" class="h-3 w-3"></i> {{ __('Share a coupon') }}
            </a>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            @foreach ($tabs as $value => $label)
                <a href="{{ route('coupons.index', ['type' => $value]) }}" class="{{ $type->value === $value ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="surface mt-3 flex flex-wrap items-center gap-6 p-4 text-xs text-slate-300">
            <div>
                <span class="text-[10px] uppercase tracking-[0.12em] text-slate-500">{{ __('Success rate') }}</span>
                <p class="mt-1 font-display text-xl font-bold text-white">{{ $rate !== null ? $rate.'%' : __('Not enough settled coupons') }}</p>
            </div>
            <div>
                <span class="text-[10px] uppercase tracking-[0.12em] text-slate-500">{{ __('Won / lost') }}</span>
                <p class="mt-1 font-mono text-white">{{ $rates[$type->value]['won'] ?? 0 }} / {{ $rates[$type->value]['lost'] ?? 0 }}</p>
            </div>
            @if ($type->value === 'ai')
                <p class="max-w-md text-[11px] text-slate-500">{{ __('AI coupons only use markets whose past hit rate was measured on enough settled predictions and matches the stated probability. Past results do not guarantee future ones.') }}</p>
            @else
                <p class="max-w-md text-[11px] text-slate-500">{{ __('Submitted by members and published after admin review. Stake and odds are provided by the submitter.') }}</p>
            @endif
        </div>

        <div class="mt-4 grid gap-3">
            @forelse ($coupons as $coupon)
                <article class="surface p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display text-base font-bold text-white">{{ $coupon->title ?: __('Coupon #:id', ['id' => $coupon->id]) }}</h2>
                            <p class="text-[10px] text-slate-500">
                                {{ $coupon->approved_at?->format('d M Y, H:i') }}
                                @if ($coupon->type->value === 'manual' && $coupon->user)
                                    · {{ __('by :name', ['name' => $coupon->user->name]) }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="font-mono text-electric-300">{{ __('Odds') }} {{ number_format((float) $coupon->total_odds, 2) }}</span>
                            @if ($coupon->stake !== null)
                                <span class="font-mono text-slate-300">{{ __('Stake') }} {{ number_format((float) $coupon->stake, 2) }}</span>
                            @endif
                            <span class="rounded-full border border-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.1em] text-slate-300">{{ __($coupon->result->value) }}</span>
                        </div>
                    </div>

                    <ul class="mt-3 divide-y divide-white/[0.05] text-xs">
                        @foreach ($coupon->items as $item)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span class="text-slate-300">{{ $item->match_label }}</span>
                                <span class="text-right text-slate-400">{{ $item->selection }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @empty
                <div class="surface p-6 text-center text-xs text-slate-500">
                    @if ($type->value === 'ai')
                        {{ __('No AI coupons are published yet. They appear once enough calibrated, settled history exists.') }}
                    @else
                        {{ __('No manual coupons have been approved yet.') }}
                    @endif
                </div>
            @endforelse
        </div>

        <div class="mt-4">{{ $coupons->links() }}</div>
    </div>
@endsection
