@extends('layouts.dashboard')

@section('title', __('Account security'))

@section('dashboard')
    <div class="grid gap-6 lg:grid-cols-[1fr_0.8fr]">
        <div class="space-y-6">
            @include('dashboard.partials.two-factor', ['user' => $user])

            <section class="surface p-5 sm:p-6">
                <h2 class="font-display text-[18px] font-bold text-white">{{ __('Recent sign-in activity') }}</h2>
                <div class="mt-4 divide-y divide-white/[0.06]">
                    @forelse ($recentLogins as $activity)
                        <div class="flex items-start justify-between gap-4 py-3">
                            <div>
                                <p class="text-xs font-semibold {{ $activity->successful ? 'text-slate-200' : 'text-rose-300' }}">{{ $activity->successful ? __('Successful sign-in') : __('Failed sign-in') }}</p>
                                <p class="mt-1 text-[10px] text-slate-500">{{ $activity->ip_address ?? __('Unknown IP') }} · {{ Str::limit($activity->user_agent ?? __('Unknown device'), 70) }}</p>
                            </div>
                            <time class="shrink-0 text-[10px] text-slate-600">{{ $activity->occurred_at->diffForHumans() }}</time>
                        </div>
                    @empty
                        <p class="py-4 text-xs text-slate-500">{{ __('No sign-in activity is available yet.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="surface h-fit p-5 sm:p-6">
            <h2 class="font-display text-[18px] font-bold text-white">{{ __('Active sessions') }}</h2>
            <p class="mt-1 text-[11px] text-slate-500">{{ __('Shown when database session storage is in use.') }}</p>
            <div class="mt-4 space-y-3">
                @forelse ($activeSessions as $databaseSession)
                    <div class="rounded-xl border border-white/[0.07] bg-white/[0.02] p-3">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold text-slate-200">{{ $databaseSession->ip_address ?? __('Unknown IP') }}</p>
                            @if ($databaseSession->id === session()->getId())
                                <span class="badge border-electric-400/20 bg-electric-400/10 text-electric-300">{{ __('Current') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-[10px] text-slate-500">{{ Str::limit($databaseSession->user_agent ?? __('Unknown device'), 90) }}</p>
                        <p class="mt-2 text-[10px] text-slate-600">{{ __('Active :time', ['time' => now()->setTimestamp($databaseSession->last_activity)->diffForHumans()]) }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">{{ __('Active database sessions are unavailable.') }}</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
