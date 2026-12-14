@extends('layouts.admin')

@section('title', 'Coupons')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="font-display text-[21px] font-bold text-white">Coupons</h2>
            <p class="mt-1 text-xs text-slate-500">Approve or reject member-submitted manual coupons, settle them by hand, and generate AI coupons from calibrated markets.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.coupons.sync-results') }}">
                @csrf
                <button class="btn-secondary btn-sm"><i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i> Sync AI results</button>
            </form>
            <form method="POST" action="{{ route('admin.coupons.generate-ai') }}">
                @csrf
                <button class="btn-primary btn-sm"><i data-lucide="wand-2" class="h-3.5 w-3.5"></i> Generate AI coupon</button>
            </form>
        </div>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        <x-stat-card label="Pending manual reviews" :value="number_format($pendingCount)" icon="clock" tone="amber" />
    </div>

    <form method="GET" action="{{ route('admin.coupons.index') }}" class="mt-5 flex flex-wrap gap-2">
        <select name="type" class="select h-9 w-40 text-xs">
            <option value="">All types</option>
            <option value="ai" @selected(($filters['type'] ?? '') === 'ai')>AI</option>
            <option value="manual" @selected(($filters['type'] ?? '') === 'manual')>Manual</option>
        </select>
        <select name="status" class="select h-9 w-40 text-xs">
            <option value="">All statuses</option>
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn-secondary btn-sm h-9"><i data-lucide="filter" class="h-3.5 w-3.5"></i></button>
    </form>

    <div class="mt-4 grid gap-3">
        @forelse ($coupons as $coupon)
            <article class="table-shell p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display text-sm font-bold text-white">{{ $coupon->title ?: 'Coupon #'.$coupon->id }}</h3>
                        <p class="text-[10px] text-slate-500">
                            {{ $coupon->type->label() }} · {{ $coupon->user?->name ?? 'System' }} · {{ $coupon->created_at->format('d M Y, H:i') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <span class="font-mono text-electric-300">Odds {{ number_format((float) $coupon->total_odds, 2) }}</span>
                        @if ($coupon->stake !== null)
                            <span class="font-mono text-slate-300">Stake {{ number_format((float) $coupon->stake, 2) }}</span>
                        @endif
                        <span class="rounded-full border border-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.1em] text-slate-300">{{ $coupon->status->value }}</span>
                        <span class="rounded-full border border-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.1em] text-slate-300">{{ $coupon->result->value }}</span>
                    </div>
                </div>

                <ul class="mt-3 divide-y divide-white/[0.05] text-xs">
                    @foreach ($coupon->items as $item)
                        <li class="flex justify-between gap-3 py-1.5">
                            <span class="text-slate-300">{{ $item->match_label }}</span>
                            <span class="text-slate-400">{{ $item->selection }}</span>
                        </li>
                    @endforeach
                </ul>

                @if ($coupon->rejection_reason)
                    <p class="mt-2 text-[11px] text-slate-500">Rejected: {{ $coupon->rejection_reason }}</p>
                @endif

                <div class="mt-3 flex flex-wrap items-end gap-2">
                    @if ($coupon->type->value === 'manual' && $coupon->status->value === 'pending')
                        <form method="POST" action="{{ route('admin.coupons.approve', $coupon) }}">
                            @csrf
                            <button class="btn-primary btn-sm">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.coupons.reject', $coupon) }}" class="flex items-end gap-2">
                            @csrf
                            <input name="reason" maxlength="255" placeholder="Rejection reason (optional)" class="input h-8 w-56 text-xs">
                            <button class="btn-secondary btn-sm">Reject</button>
                        </form>
                    @endif

                    @if ($coupon->type->value === 'manual' && $coupon->status->value === 'approved')
                        <div class="w-full">
                            @include('coupons.partials.result-form', ['coupon' => $coupon])
                        </div>
                        <form method="POST" action="{{ route('admin.coupons.settle', $coupon) }}" class="flex items-end gap-2">
                            @csrf
                            <select name="result" class="select h-8 text-xs">
                                <option value="won">Won</option>
                                <option value="lost">Lost</option>
                                <option value="void">Void</option>
                            </select>
                            <button class="btn-secondary btn-sm">Set result</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="table-shell p-6 text-center text-xs text-slate-500">No coupons match these filters.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $coupons->links() }}</div>
@endsection
