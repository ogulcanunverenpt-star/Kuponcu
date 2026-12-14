@extends('layouts.app')

@section('title', __('SportyBet, Bet9ja & BetKing booking codes — Kuponcu'))
@section('description', __('How Kuponcu prepares SportyBet, Bet9ja and BetKing-compatible betting slips, and why codes are only displayed after bookmaker confirmation.'))

@section('content')
    <section class="relative border-b border-white/[0.07]">
        <div class="pointer-events-none absolute inset-0 grid-glow opacity-25"></div>
        <div class="shell relative py-12 sm:py-16">
            <div class="max-w-3xl">
                <p class="kicker"><span class="h-px w-6 bg-electric-400/60"></span> {{ __('Bookmaker integrations') }}</p>
                <h1 class="mt-3 font-display text-[30px] font-bold tracking-tight text-white sm:text-4xl">{{ __('Real codes. Or an honest manual fallback.') }}</h1>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-400">
                    {{ __('Create a selection list, choose a bookmaker, and let Kuponcu request the code. Bet9ja, BetKing and SportyBet codes are created and verified automatically through their own guest booking flows. If a bookmaker is not listing a selection, Kuponcu falls back to a clean manual list instead of inventing a code.') }}
                </p>
            </div>
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('builder.index') }}" class="btn-primary btn-sm"><i data-lucide="layers" class="h-3.5 w-3.5"></i> {{ __('Open prediction builder') }}</a>
                <a href="{{ route('predictions.index') }}" class="btn-secondary btn-sm">{{ __('Find predictions') }}</a>
            </div>
        </div>
    </section>

    <section class="shell py-10">
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($integrations as $integration)
                <div class="flex h-full flex-col rounded-xl border border-[#e2e6e0] bg-[#ffffff] p-5 shadow-card sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-mono text-[9px] uppercase tracking-[0.12em] text-slate-600">{{ __('Bookmaker') }}</p>
                            <h2 class="mt-2 font-display text-[28px] font-bold text-white">{{ $integration->name }}</h2>
                            <p class="font-mono text-[9px] uppercase tracking-[0.1em] text-slate-500">{{ __('Betting slip transfer') }}</p>
                        </div>
                        @if ($direct[$integration->slug] ?? false)
                            <span class="badge border-electric-400/25 bg-electric-400/10 text-electric-300 ring-electric-400/20"><i data-lucide="check-circle-2" class="h-3 w-3"></i> {{ __('Direct code') }}</span>
                        @else
                            <span class="badge border-amber-400/25 bg-amber-400/10 text-amber-300 ring-amber-400/20">{{ __('Manual transfer') }}</span>
                        @endif
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-2 text-[11px]">
                        <div class="rounded-lg border border-white/[0.06] bg-white/[0.025] p-3">
                            <p class="text-slate-500">{{ __('Integration') }}</p>
                            <p class="mt-0.5 font-semibold text-white">{{ $integration->is_enabled ? __('Enabled') : __('Disabled') }}</p>
                        </div>
                        <div class="rounded-lg border border-white/[0.06] bg-white/[0.025] p-3">
                            <p class="text-slate-500">{{ __('Booking code') }}</p>
                            <p class="mt-0.5 font-semibold {{ ($direct[$integration->slug] ?? false) ? 'text-electric-300' : 'text-amber-300' }}">{{ ($direct[$integration->slug] ?? false) ? __('Bookmaker-confirmed') : __('Created by you in-app') }}</p>
                        </div>
                    </div>

                    <p class="mt-4 text-xs leading-relaxed text-slate-400">{{ $instructions[$integration->slug] ?? __('Transfer your selections manually.') }}</p>

                    <div class="mt-auto flex flex-col gap-2 pt-5 sm:flex-row">
                        <a href="{{ route('builder.index', ['bookmaker' => $integration->slug]) }}" class="btn-primary btn-sm flex-1">{{ __('Create :name slip', ['name' => $integration->name]) }} <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
                        <a href="{{ $integration->website_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">{{ __('Open bookmaker') }} <i data-lucide="external-link" class="h-3.5 w-3.5"></i></a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="surface p-6 sm:p-8">
                <p class="kicker"><i data-lucide="list-checks" class="h-3.5 w-3.5"></i> {{ __('Workflow') }}</p>
                <h2 class="mt-2 font-display text-[21px] font-bold text-white">{{ __('What happens when you generate a slip') }}</h2>
                <div class="mt-6 space-y-4">
                    @foreach ([
                        ['title' => __('Select predictions'), 'text' => __('Add one market per fixture. The slip snapshots the model probability and available odds.')],
                        ['title' => __('Choose the bookmaker'), 'text' => __('The same selections can be prepared for SportyBet, Bet9ja or BetKing from the builder.')],
                        ['title' => __('Bookmaker confirmation'), 'text' => __('Kuponcu submits the selections through the bookmaker\'s own booking endpoint and waits for a confirmation response.')],
                        ['title' => __('Code display or manual list'), 'text' => __('A code appears only once the bookmaker confirms it. Otherwise you get a copy-ready manual transfer list.')],
                    ] as $index => $step)
                        <div class="flex gap-3">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-white/10 bg-white/[0.04] font-mono text-[10px] font-bold text-electric-300">{{ $index + 1 }}</span>
                            <div>
                                <p class="text-xs font-semibold text-white">{{ $step['title'] }}</p>
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-500">{{ $step['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="surface border-rose-400/15 bg-rose-500/[0.035] p-6 sm:p-8">
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-alert" class="h-5 w-5 text-rose-300"></i>
                    <h2 class="font-display text-[18px] font-bold text-white">{{ __('Our non-negotiable rule') }}</h2>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-slate-300">
                    {{ __('A booking code is a bookmaker asset. Kuponcu will never generate a random string, imitate a code, or tell you a code exists before the bookmaker has confirmed it.') }}
                </p>
                <div class="mt-5 space-y-2.5">
                    @foreach ([
                        __('We store the exact bookmaker response when a code is confirmed.'),
                        __('Manual transfers are clearly labelled and never look like codes.'),
                        __('You can copy the full selection list and use the bookmaker\'s own share feature.'),
                        __('Admin credentials and API keys are encrypted at rest.'),
                    ] as $point)
                        <p class="flex items-start gap-2 text-[11px] leading-relaxed text-slate-400"><i data-lucide="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-electric-400"></i>{{ $point }}</p>
                    @endforeach
                </div>
                <a href="{{ route('responsible-gambling') }}" class="btn-secondary btn-sm mt-5 w-full">{{ __('Responsible gambling resources') }}</a>
            </div>
        </div>
    </section>
@endsection
