@extends('layouts.app')

@section('title', __('Responsible gambling — Kuponcu'))
@section('description', __('Kuponcu is an analytics platform, not a bookmaker. Read our responsible gambling guidance, probability education and support resources.'))

@section('content')
    <section class="relative border-b border-white/[0.07]">
        <div class="pointer-events-none absolute inset-0 grid-glow opacity-20"></div>
        <div class="shell relative py-14 sm:py-20">
            <div class="max-w-3xl">
                <span class="grid h-12 min-w-12 place-items-center rounded-xl border border-rose-400/30 bg-rose-500/10 text-sm font-bold text-rose-300">18+</span>
                <p class="kicker mt-5"><span class="h-px w-6 bg-rose-400/60"></span> {{ __('Responsible gambling') }}</p>
                <h1 class="mt-3 font-display text-[40px] font-bold leading-tight tracking-tight text-white sm:text-5xl">{{ __('Keep it analytical.') }} <span class="text-rose-300">{{ __('Keep it safe.') }}</span></h1>
                <p class="mt-5 text-base leading-relaxed text-slate-400">
                    {{ __('Kuponcu is a football analytics service, not a bookmaker. We do not accept stakes, hold funds or pay winnings. A probability is information — not a promise, and certainly not a plan to make money.') }}
                </p>
            </div>
        </div>
    </section>

    <section class="shell py-12">
        <div class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="space-y-6">
                <div class="surface p-6 sm:p-8">
                    <h2 class="font-display text-[25px] font-bold text-white">{{ __('What a probability actually means') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400">
                        {{ __('If the model gives a selection a 65% probability, it is saying that similar historical situations resolved in its favour about 65 times out of 100. It is not saying it will win. Ten selections at 65% can easily produce four losses.') }}
                    </p>
                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        @foreach ([
                            ['label' => __('65% probability'), 'text' => __('Roughly 2 losses per 5 similar picks over a large sample.'), 'tone' => 'text-electric-300'],
                            ['label' => __('High confidence'), 'text' => __('A relative model lean — never a promise of a win.'), 'tone' => 'text-amber-300'],
                            ['label' => __('One result'), 'text' => __('Single outcomes carry huge variance. No model removes that.'), 'tone' => 'text-sky-300'],
                        ] as $item)
                            <div class="rounded-xl border border-white/[0.07] bg-white/[0.025] p-4">
                                <p class="text-xs font-bold {{ $item['tone'] }}">{{ $item['label'] }}</p>
                                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">{{ $item['text'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="surface p-6 sm:p-8">
                    <h2 class="font-display text-[25px] font-bold text-white">{{ __('Practical safeguards') }}</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ([
                            [__('Set a fixed budget'), __('Decide in advance what you can afford to lose. Treat it as the cost of entertainment, never as an investment.')],
                            [__('Never chase losses'), __('Increasing stakes to recover a loss is one of the strongest predictors of harm.')],
                            [__('Pause after a loss run'), __('Variance can produce long losing streaks even with a good model. Step away rather than escalating.')],
                            [__('Do not stake borrowed money'), __('Never use credit, rent money or money needed for essentials.')],
                            [__('Keep records'), __('Our prediction history is transparent. Compare your staking decisions against the actual long-run record.')],
                            [__('Use bookmaker controls'), __('Deposit limits, loss limits, time-outs and self-exclusion exist for a reason. Use them.')],
                        ] as $tip)
                            <div class="flex gap-3 rounded-xl border border-white/[0.06] bg-white/[0.02] p-4">
                                <i data-lucide="shield-check" class="mt-0.5 h-4 w-4 shrink-0 text-electric-300"></i>
                                <div>
                                    <p class="text-xs font-semibold text-white">{{ $tip[0] }}</p>
                                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">{{ $tip[1] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="surface border-rose-400/15 bg-rose-500/[0.035] p-6 sm:p-8">
                    <h2 class="font-display text-[25px] font-bold text-white">{{ __('If gambling is no longer fun') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">
                        {{ $helpline ?: __('Speak to a qualified support service. You are not alone, and help is available.') }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="https://www.gamblingtherapy.org" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">Gambling Therapy <i data-lucide="external-link" class="h-3.5 w-3.5"></i></a>
                        <a href="https://www.begambleaware.org" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">BeGambleAware <i data-lucide="external-link" class="h-3.5 w-3.5"></i></a>
                    </div>
                </div>
            </div>

            <aside class="space-y-4">
                <div class="surface p-6">
                    <div class="flex items-center gap-2">
                        <i data-lucide="info" class="h-4 w-4 text-sky-300"></i>
                        <p class="text-xs font-semibold text-white">{{ __('What Kuponcu is not') }}</p>
                    </div>
                    <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-slate-400">
                        <li class="flex gap-2"><i data-lucide="x" class="mt-0.5 h-3 w-3 shrink-0 text-rose-400"></i> {{ __('Not a bookmaker or betting operator.') }}</li>
                        <li class="flex gap-2"><i data-lucide="x" class="mt-0.5 h-3 w-3 shrink-0 text-rose-400"></i> {{ __('Not a guaranteed-win service.') }}</li>
                        <li class="flex gap-2"><i data-lucide="x" class="mt-0.5 h-3 w-3 shrink-0 text-rose-400"></i> {{ __('Not financial or investment advice.') }}</li>
                        <li class="flex gap-2"><i data-lucide="x" class="mt-0.5 h-3 w-3 shrink-0 text-rose-400"></i> {{ __('Not a way to recover losses.') }}</li>
                    </ul>
                </div>

                <div class="surface p-6">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="h-4 w-4 text-electric-300"></i>
                        <p class="text-xs font-semibold text-white">{{ __('What we do stand for') }}</p>
                    </div>
                    <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-slate-400">
                        <li class="flex gap-2"><i data-lucide="check" class="mt-0.5 h-3 w-3 shrink-0 text-electric-400"></i> {{ __('Transparent probabilities with the reasoning shown.') }}</li>
                        <li class="flex gap-2"><i data-lucide="check" class="mt-0.5 h-3 w-3 shrink-0 text-electric-400"></i> {{ __('A public, immutable settled-prediction history.') }}</li>
                        <li class="flex gap-2"><i data-lucide="check" class="mt-0.5 h-3 w-3 shrink-0 text-electric-400"></i> {{ __('Clear experimental labelling where data is limited.') }}</li>
                        <li class="flex gap-2"><i data-lucide="check" class="mt-0.5 h-3 w-3 shrink-0 text-electric-400"></i> {{ __('No fabricated booking codes, ever.') }}</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-6 text-center">
                    <p class="font-display text-[30px] font-bold text-white">18+</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">{{ __('You must be at least 18 years old to use betting-related features. Age restrictions vary by jurisdiction; follow local law.') }}</p>
                </div>

                <div class="surface p-6">
                    <p class="text-xs font-semibold text-white">{{ $notice ? __('Platform notice') : __('Analytics, not gambling') }}</p>
                    <p class="mt-2 text-[11px] leading-relaxed text-slate-500">{{ $notice ?: __('Kuponcu provides statistical analysis. It does not accept wagers or guarantee outcomes.') }}</p>
                    <a href="{{ route('how-it-works') }}" class="mt-3 inline-flex items-center gap-1 text-[11px] font-semibold text-electric-300 hover:text-electric-200">{{ __('Read the methodology') }} <i data-lucide="arrow-right" class="h-3 w-3"></i></a>
                </div>
            </aside>
        </div>
    </section>
@endsection
