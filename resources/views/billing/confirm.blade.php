@extends('layouts.app')

@section('title', __('Switch to :plan — Kuponcu', ['plan' => $plan->name]))
@section('description', __('Confirm your Kuponcu plan change before continuing to checkout.'))

@section('content')
    @php
        $estimatedEnd = match ($plan->billing_period) {
            'weekly' => now()->addWeek(),
            'monthly' => now()->addMonth(),
            'yearly' => now()->addYear(),
            default => null,
        };
        $periodLabel = match ($plan->billing_period) {
            'weekly' => __('week'),
            'monthly' => __('month'),
            'yearly' => __('year'),
            default => $plan->billing_period,
        };
    @endphp

    <div class="shell max-w-3xl py-8">
        <a href="{{ route('pricing') }}" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-400 hover:text-slate-200">
            <span aria-hidden="true">←</span> {{ __('Back to plans') }}
        </a>

        <div class="mt-4 rounded-xl bg-[#103d2a] px-5 py-6">
            <p class="text-[9px] font-bold uppercase tracking-[0.14em] text-[#9ebbaa]">{{ __(':type confirmation', ['type' => $changeType]) }}</p>
            <h1 class="mt-2 font-display text-[28px] font-bold tracking-[-0.03em] text-[#f7f5ee]">{{ __('Switch to :plan', ['plan' => $plan->name]) }}</h1>
            <p class="mt-2 max-w-xl text-[12px] leading-relaxed text-[#aec7b8]">
                {{ __('You are moving from :current to :new. Read what happens before you continue.', ['current' => $currentPlan?->name, 'new' => $plan->name]) }}
            </p>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="surface p-4">
                <p class="text-[9px] font-bold uppercase tracking-[0.1em] text-slate-500">{{ __('Current plan') }}</p>
                <p class="mt-2 font-display text-lg font-bold text-slate-100">{{ $currentPlan?->name }}</p>
                <p class="mt-1 text-[11px] text-slate-500">
                    {{ $currentPlan?->currency }} {{ number_format((float) $currentPlan?->price) }} /
                    {{ $currentPlan?->billing_period === 'yearly' ? __('year') : ($currentPlan?->billing_period === 'weekly' ? __('week') : __('month')) }}
                </p>
                @if ($subscription->ends_at)
                    <p class="mt-1 text-[10px] text-slate-500">{{ __('Paid through :date', ['date' => $subscription->ends_at->format('d M Y H:i')]) }}</p>
                @endif
            </div>

            <div class="surface p-4 ring-1 ring-[#1f7a4d]">
                <p class="text-[9px] font-bold uppercase tracking-[0.1em] text-[#1d7047]">{{ __('New plan') }}</p>
                <p class="mt-2 font-display text-lg font-bold text-slate-100">{{ $plan->name }}</p>
                <p class="mt-1 text-[11px] text-slate-500">
                    {{ $plan->currency }} {{ number_format((float) $plan->price) }} / {{ $periodLabel }}
                </p>
                @if ($estimatedEnd)
                    <p class="mt-1 text-[10px] text-slate-500">{{ __('Runs until about :date', ['date' => $estimatedEnd->format('d M Y')]) }}</p>
                @endif
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-[#e8dcc1] bg-[#faf6ec] px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-[#8a6b2a]">{{ __('This starts immediately') }}</p>
            <ul class="mt-2 space-y-1.5 text-[11px] leading-relaxed text-[#7a6431]">
                <li>{{ __('Your :plan plan ends as soon as this payment is confirmed.', ['plan' => $currentPlan?->name]) }}</li>
                <li>{{ __('The new :plan plan starts at that moment — there is no gap in access.', ['plan' => $plan->name]) }}</li>
                <li>{{ __('Unused time on your current plan is not refunded or credited toward the new plan.') }}</li>
                <li>{{ __('Auto-renew on your current plan is turned off so it cannot charge you again.') }}</li>
                <li>{{ __('You can turn off auto-renew on the new plan at any time; access continues to the end of the paid period.') }}</li>
            </ul>
        </div>

        <div class="surface mt-4 p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">{{ __('Due today') }}</p>
                    <p class="mt-1 font-display text-2xl font-bold text-slate-100">{{ $plan->currency }} {{ number_format((float) $plan->price) }}</p>
                </div>
                <p class="max-w-[220px] text-right text-[10px] leading-relaxed text-slate-500">{{ __('Charged once by our payment partner when you continue to checkout.') }}</p>
            </div>

            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('pricing') }}" class="btn-secondary btn-sm">{{ __('Keep current plan') }}</a>
                <form method="POST" action="{{ route('billing.checkout', $plan) }}" data-ajax="false">
                    @csrf
                    <button class="btn-primary btn-sm w-full">{{ __('Pay :amount and switch', ['amount' => $plan->currency.' '.number_format((float) $plan->price)]) }}</button>
                </form>
            </div>
        </div>

        <p class="mt-3 text-center text-[10px] leading-relaxed text-slate-500">
            {{ __('Kuponcu is an analytics service, not a bookmaker. Probabilities are estimates, not guarantees.') }}
        </p>
    </div>
@endsection
