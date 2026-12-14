@extends('layouts.app')

@section('title', __('Prediction builder — Kuponcu'))
@section('description', __('Select model predictions across markets and prepare a SportyBet, Bet9ja or BetKing-compatible slip. Real booking codes only.'))

@php
    $selectedProbability = $selections->reduce(fn ($carry, $prediction) => $carry * ((float) $prediction->probability / 100), 1.0) * 100;
    $allHaveOdds = $selections->isNotEmpty() && $selections->every(fn ($prediction) => $prediction->odds !== null);
    $totalOdds = $allHaveOdds ? $selections->reduce(fn ($carry, $prediction) => $carry * (float) $prediction->odds, 1.0) : null;
@endphp

@php $freeMarkets = config('plans.free_markets', []); @endphp

@section('content')
    <section class="relative border-b border-white/[0.07]">
        <div class="pointer-events-none absolute inset-0 grid-glow opacity-25"></div>
        <div class="shell relative py-10 sm:py-12">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="kicker"><span class="h-px w-6 bg-electric-400/60"></span> {{ __('Prediction builder') }}</p>
                    <h1 class="mt-3 font-display text-[30px] font-bold tracking-tight text-white sm:text-4xl">{{ __('Compose your slip. Keep the reasoning.') }}</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400">{{ __('Choose one market per match, compare probability and confidence, then prepare a bookmaker-compatible selection list for SportyBet, Bet9ja or BetKing.') }}</p>
                </div>
                <div class="flex items-center gap-2 text-[10px] text-slate-500">
                    @foreach ([['1', __('Select picks')], ['2', __('Choose bookmaker')], ['3', __('Create slip')]] as $step)
                        <span class="flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.03] px-3 py-1.5"><span class="grid h-4 w-4 place-items-center rounded-full bg-electric-400/15 font-mono text-[9px] font-bold text-electric-300">{{ $step[0] }}</span>{{ $step[1] }}</span>
                        @if (! $loop->last)<i data-lucide="chevron-right" class="h-3 w-3"></i>@endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="shell grid gap-6 py-8 lg:grid-cols-[1.45fr_0.85fr] lg:items-start">
        <div class="space-y-5">
            <div class="surface p-4 sm:p-5">
                <form method="GET" action="{{ route('builder.index') }}" data-ajax="true" class="grid gap-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
                    <div>
                        <label class="label" for="league">{{ __('League') }}</label>
                        <select id="league" name="league" class="select">
                            <option value="">{{ __('All leagues') }}</option>
                            @foreach ($leagues as $league)
                                <option value="{{ $league->id }}" @selected((string) ($filters['league'] ?? '') === (string) $league->id)>{{ $league->filterLabel() }} ({{ $league->matches_count }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="market">{{ __('Market') }}</label>
                        <select id="market" name="market" class="select">
                            <option value="">{{ __('All markets') }}</option>
                            @foreach ($markets as $market)
                                <option value="{{ $market->code }}" @selected(($filters['market'] ?? '') === $market->code)>{{ $market->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="confidence">{{ __('Confidence') }}</label>
                        <select id="confidence" name="confidence" class="select">
                            <option value="">{{ __('Any') }}</option>
                            @foreach (['high' => __('High'), 'medium' => __('Medium'), 'low' => __('Low')] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['confidence'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary h-[42px] px-4"><i data-lucide="filter" class="h-4 w-4"></i></button>
                </form>
            </div>

            <div class="flex items-center justify-between">
                <h2 class="font-display text-[18px] font-bold text-white">{{ __('Recommended picks') }}</h2>
                <span class="text-[11px] text-slate-500">{{ __(':count available', ['count' => $available->count()]) }}</span>
            </div>

            <div class="space-y-2.5">
                @forelse ($available as $prediction)
                    @php
                        $fixture = $prediction->fixture;
                        $alreadySelected = in_array($fixture->id, $selectedFixtureIds, true);
                    @endphp
                    <div class="surface flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <div class="flex -space-x-2">
                                <x-team-crest :team="$fixture->homeTeam" size="sm" />
                                <x-team-crest :team="$fixture->awayTeam" size="sm" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-white">{{ $fixture->homeTeam->short_name ?: $fixture->homeTeam->name }} <span class="text-slate-500">{{ __('vs') }}</span> {{ $fixture->awayTeam->short_name ?: $fixture->awayTeam->name }}</p>
                                <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500">
                                    <span>{{ $fixture->league->short_name }}</span><span>·</span>
                                    <span>{{ $fixture->kickoff_at->format('D j M, H:i') }}</span>
                                    <span>·</span>
                                    <span class="text-slate-400">{{ $prediction->market->name }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 sm:justify-end">
                            <div class="min-w-0 sm:text-right">
                                <p class="truncate text-xs font-semibold text-white">{{ $prediction->outcome_label }}</p>
                                <div class="mt-1 flex items-center gap-2 sm:justify-end">
                                    <span class="font-mono text-sm font-bold text-electric-300">{{ number_format((float) $prediction->probability, 1) }}%</span>
                                    <x-confidence-badge :confidence="$prediction->confidence" class="!px-2 !py-0.5 !text-[8px]" />
                                </div>
                            </div>
                            @if ($alreadySelected)
                                <span class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-electric-400/20 bg-electric-400/10 px-3 text-[10px] font-semibold text-electric-300"><i data-lucide="check" class="h-3.5 w-3.5"></i> {{ __('Selected') }}</span>
                            @elseif (! $accountHasPremium && ! in_array($prediction->market->code, $freeMarkets, true))
                                <a href="{{ route('pricing') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#d9ded7] bg-[#f7f7f2] px-3 text-[10px] font-semibold text-[#1d7047]"><i data-lucide="lock" class="h-3.5 w-3.5"></i> Pro</a>
                            @else
                                <form method="POST" action="{{ route('builder.add', $prediction) }}" data-ajax="true">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm h-9"><i data-lucide="plus" class="h-3.5 w-3.5"></i> {{ __('Add') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="search" :title="__('No recommended picks match')" :description="__('Widen the filters, or open a match analysis page to choose another market outcome.')" :action-label="__('Browse all predictions')" :action-url="route('predictions.index')" />
                @endforelse
            </div>
        </div>

        {{-- Selection panel --}}
        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="surface p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-[18px] font-bold text-white">{{ __('Your selections') }}</h2>
                    <span class="badge {{ $selections->count() > 0 ? 'border-electric-400/20 bg-electric-400/10 text-electric-300 ring-electric-400/20' : 'border-white/10 bg-white/[0.04] text-slate-400 ring-white/10' }}">{{ $selections->count() }}/{{ $selectionLimit }}</span>
                </div>

                @if (! $accountHasPremium)
                    <a href="{{ route('pricing') }}" class="mt-3 flex items-center justify-between rounded-lg bg-[#edf4ee] px-3 py-2 text-[9px] font-semibold text-[#1d7047] hover:bg-[#e4efe6]"><span>{{ __('Unlock all markets and 20 picks') }}</span><span class="text-[8px] uppercase tracking-[0.05em]">{{ __('From') }} ₦5,000/week →</span></a>
                @endif

                @if ($selections->isNotEmpty())
                    <div class="mt-4 space-y-2">
                        @foreach ($selections as $prediction)
                            <div class="rounded-xl border border-white/[0.07] bg-white/[0.025] p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-[11px] font-semibold text-white">{{ $prediction->fixture->homeTeam->short_name ?: $prediction->fixture->homeTeam->name }} {{ __('vs') }} {{ $prediction->fixture->awayTeam->short_name ?: $prediction->fixture->awayTeam->name }}</p>
                                        <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $prediction->market->name }}</p>
                                        <p class="mt-1 truncate text-xs text-slate-300">{{ $prediction->outcome_label }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('builder.remove', $prediction) }}" data-ajax="true">
                                        @csrf
                                        <button type="submit" class="text-slate-600 transition hover:text-rose-300" title="{{ __('Remove selection') }}" aria-label="{{ __('Remove :outcome', ['outcome' => $prediction->outcome_label]) }}"><i data-lucide="x" class="h-3.5 w-3.5"></i></button>
                                    </form>
                                </div>
                                <div class="mt-2 flex items-center justify-between">
                                    <span class="font-mono text-[10px] text-electric-300">{{ number_format((float) $prediction->probability, 1) }}%</span>
                                    <span class="text-[9px] text-slate-600">{{ $prediction->fixture->kickoff_at->format('D H:i') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 space-y-2 rounded-xl border border-white/[0.07] bg-ink-900/60 p-3 text-[11px]">
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('Selections') }}</span><span class="font-semibold text-white">{{ $selections->count() }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('Combined model probability*') }}</span><span class="font-mono font-semibold text-electric-300">{{ number_format($selectedProbability, 2) }}%</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('Total odds') }}</span><span class="font-mono font-semibold text-white">{{ $totalOdds ? number_format($totalOdds, 2) : '—' }}</span></div>
                    </div>
                    <p class="mt-2 text-[9px] leading-relaxed text-slate-600">{{ __('*Product of model probabilities. Selections may be correlated, so this is not a mathematically precise accumulator probability.') }}</p>

                    <form method="POST" action="{{ route('builder.clear') }}" data-ajax="true" class="mt-3">
                        @csrf
                        <button type="submit" class="btn-ghost btn-sm w-full text-slate-500 hover:text-rose-300"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i> {{ __('Clear builder') }}</button>
                    </form>
                @else
                    <div class="mt-6 rounded-xl border border-dashed border-white/10 bg-white/[0.02] p-6 text-center">
                        <span class="mx-auto grid h-10 w-10 place-items-center rounded-xl bg-white/[0.04] text-slate-500"><i data-lucide="layers" class="h-5 w-5"></i></span>
                        <p class="mt-3 text-xs font-semibold text-slate-300">{{ __('No selections yet') }}</p>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500">{{ __('Add recommended picks from this page or from any match analysis.') }}</p>
                    </div>
                @endif
            </div>

            @if ($selections->isNotEmpty())
                <div class="surface p-5">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ __('Share a manual coupon') }}</p>
                    <p class="mt-1.5 text-[10px] leading-relaxed text-slate-500">{{ __('Submissions are reviewed by an admin before they are published.') }}</p>

                    @auth
                        <form method="POST" action="{{ route('coupons.store') }}" class="mt-3 space-y-3">
                            @csrf
                            @foreach ($selections as $prediction)
                                <input type="hidden" name="items[{{ $loop->index }}][prediction_id]" value="{{ $prediction->id }}">
                            @endforeach
                            <div>
                                <label class="label" for="builder_title">{{ __('Title (optional)') }}</label>
                                <input id="builder_title" name="title" maxlength="120" value="{{ old('title') }}" class="input h-9 text-xs">
                            </div>
                            <div>
                                <label class="label" for="builder_total_odds">{{ __('Total odds') }}</label>
                                <input id="builder_total_odds" name="total_odds" type="number" step="0.01" min="{{ $minOdds }}" max="{{ $maxOdds }}" value="{{ old('total_odds', $totalOdds ? number_format($totalOdds, 2, '.', '') : '') }}" required class="input h-9 text-xs">
                            </div>
                            <div>
                                <label class="label" for="builder_stake">{{ __('Stake (optional)') }}</label>
                                <input id="builder_stake" name="stake" type="number" step="0.01" min="0" value="{{ old('stake') }}" class="input h-9 text-xs">
                            </div>
                            <button type="submit" class="btn-primary w-full">{{ __('Submit for review') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary btn-sm mt-3 w-full">{{ __('Log in to share a manual coupon') }}</a>
                    @endauth
                </div>

                <form method="POST" action="{{ route('builder.store') }}" class="surface p-5">
                    @csrf
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ __('Create a bookmaker slip') }}</p>
                    <p class="mt-1.5 text-[10px] leading-relaxed text-slate-500">{{ __('Choose a bookmaker to create the selection slip. BetKing and SportyBet codes are created and verified automatically.') }}</p>

                    <div class="mt-3 grid gap-2">
                        @foreach ($bookmakers as $bookmaker)
                            @php
                                $support = $bookmakerSupport[$bookmaker->slug] ?? ['supported' => true, 'missing' => []];
                            @endphp
                            <button type="submit" name="bookmaker" value="{{ $bookmaker->slug }}" @disabled(! $support['supported']) class="group flex items-center gap-3 rounded-xl border p-3 text-left transition disabled:cursor-not-allowed disabled:opacity-55 {{ ($preferredBookmaker ?? '') === $bookmaker->slug && $support['supported'] ? 'border-electric-400/40 bg-electric-400/[0.08]' : 'border-white/10 bg-white/[0.02]' }} {{ $support['supported'] ? 'hover:border-electric-400/30 hover:bg-electric-400/[0.04]' : '' }}">
                                @if ($bookmaker->logo_url)
                                    <img src="{{ $bookmaker->logo_url }}" alt="{{ $bookmaker->name }}" class="h-6 w-auto">
                                @else
                                    <span class="text-xs font-semibold text-white">{{ $bookmaker->name }}</span>
                                @endif
                                <div class="ml-auto text-right">
                                    @if ($support['supported'])
                                        <p class="text-[10px] font-semibold text-white">{{ __('Create :name slip', ['name' => $bookmaker->name]) }}</p>
                                        <p class="text-[9px] text-slate-500">{{ app(\App\Services\Bookmakers\BookmakerManager::class)->driver($bookmaker)->supportsDirectBooking($bookmaker) ? __('Real code, verified automatically') : __('Manual transfer list') }}</p>
                                    @else
                                        <p class="text-[10px] font-semibold text-white">{{ __('Not available for this slip') }}</p>
                                        <p class="text-[9px] text-slate-500">{{ \Illuminate\Support\Str::limit(implode(' · ', $support['missing']), 70) }}</p>
                                    @endif
                                </div>
                                <i data-lucide="{{ $support['supported'] ? 'arrow-right' : 'lock' }}" class="h-3.5 w-3.5 text-slate-500 {{ $support['supported'] ? 'transition group-hover:translate-x-0.5 group-hover:text-electric-300' : '' }}"></i>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-3 flex items-start gap-2 rounded-lg border border-amber-400/15 bg-amber-400/[0.05] p-2.5">
                        <i data-lucide="triangle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-300"></i>
                        <p class="text-[9px] leading-relaxed text-amber-100/75">{{ __('No booking code is invented. Codes come only from the bookmaker\'s own system; otherwise you receive a copy-ready manual transfer list.') }}</p>
                    </div>
                </form>
            @endif

            <div class="rounded-2xl border border-rose-400/15 bg-rose-500/[0.04] p-4">
                <div class="flex items-center gap-2">
                    <span class="grid h-5 min-w-5 place-items-center rounded border border-rose-400/30 bg-rose-500/10 text-[8px] font-bold text-rose-300">18+</span>
                    <p class="text-[11px] font-semibold text-rose-200">{{ __('Play responsibly') }}</p>
                </div>
                <p class="mt-1.5 text-[10px] leading-relaxed text-slate-500">{{ __('Probabilities are estimates, not guarantees. Only stake what you can afford to lose.') }}</p>
            </div>
        </aside>
    </section>
@endsection
