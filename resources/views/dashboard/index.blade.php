@extends('layouts.dashboard')

@section('title', __('My dashboard'))

@section('dashboard')
    @php
        $platformLiveSettled = (int) ($platform['settled'] ?? 0);
        $platformBacktestSettled = (int) ($platform['backtest_settled'] ?? 0);
        $showPlatformBacktest = $platformLiveSettled === 0 && $platformBacktestSettled > 0;
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="{{ __('Saved predictions') }}" :value="number_format($saved->count())" icon="bookmark" :note="$saved->count() > 0 ? __('Latest saved picks below') : __('Save picks from any analysis')" />
        <x-stat-card label="{{ __('Builder selections') }}" :value="$builderCount" icon="layers" tone="sky" note="{{ __('One market per match') }}" />
        <x-stat-card label="{{ __('My slip accuracy') }}" :value="$personal['total'] > 0 ? $personal['accuracy'] : '—'" :suffix="$personal['total'] > 0 ? '%' : ''" icon="gauge" tone="amber" :note="$personal['total'] > 0 ? __(':wins won of :total settled saved picks', ['wins' => $personal['wins'], 'total' => $personal['total']]) : __('Settles as saved picks complete')" />
        <x-stat-card :label="$showPlatformBacktest ? __('Backtest accuracy') : __('Platform accuracy')" :value="$platformLiveSettled > 0 ? $platform['accuracy'] : ($showPlatformBacktest ? $platform['backtest_accuracy'] : '—')" :suffix="($platformLiveSettled > 0 || $showPlatformBacktest) ? '%' : ''" icon="activity" tone="slate" :note="$platformLiveSettled > 0 ? __(':count settled predictions', ['count' => number_format($platformLiveSettled)]) : ($showPlatformBacktest ? __(':count retrospective backtest results', ['count' => number_format($platformBacktestSettled)]) : __('No settled results yet'))" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
        <div class="space-y-6">
            <div class="surface p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="kicker"><i data-lucide="sparkles" class="h-3.5 w-3.5"></i> {{ __('High confidence') }}</p>
                        <h2 class="mt-2 font-display text-[18px] font-bold text-white">{{ __('Recommended for you') }}</h2>
                    </div>
                    <a href="{{ route('predictions.index', ['confidence' => 'high']) }}" class="text-[11px] font-semibold text-electric-300 hover:text-electric-200">{{ __('View all') }}</a>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse ($recommendations as $prediction)
                        <div class="flex flex-col gap-3 rounded-xl border border-white/[0.07] bg-white/[0.02] p-3.5 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <div class="flex -space-x-2">
                                    <x-team-crest :team="$prediction->fixture->homeTeam" size="sm" />
                                    <x-team-crest :team="$prediction->fixture->awayTeam" size="sm" />
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('predictions.show', $prediction->fixture) }}" class="truncate text-xs font-semibold text-white hover:text-electric-200">{{ __(':home vs :away', ['home' => $prediction->fixture->homeTeam->short_name ?: $prediction->fixture->homeTeam->name, 'away' => $prediction->fixture->awayTeam->short_name ?: $prediction->fixture->awayTeam->name]) }}</a>
                                    <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $prediction->market->name }} · {{ $prediction->outcome_label }}</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 pl-0 sm:justify-end">
                                <span class="font-mono text-sm font-bold text-electric-300">{{ number_format((float) $prediction->probability, 1) }}%</span>
                                @if ($prediction->fixture->isPredictionOpen() && ! $prediction->isLocked())
                                    <form method="POST" action="{{ route('builder.add', $prediction) }}">
                                        @csrf
                                        <button type="submit" class="icon-btn h-8 w-8" title="{{ __('Add to builder') }}"><i data-lucide="plus" class="h-3.5 w-3.5"></i></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-white/10 bg-white/[0.02] p-6 text-center">
                            <p class="text-xs text-slate-500">{{ __('No high-confidence picks available right now. Browse all upcoming fixtures.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="surface overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-white/[0.07] p-5">
                    <div>
                        <h2 class="font-display text-[18px] font-bold text-white">{{ __('Recently saved') }}</h2>
                        <p class="mt-1 text-[11px] text-slate-500">{{ __('Your bookmarked model predictions.') }}</p>
                    </div>
                    <a href="{{ route('dashboard.saved') }}" class="text-[11px] font-semibold text-electric-300">{{ __('Open saved') }}</a>
                </div>
                <div class="divide-y divide-white/[0.05]">
                    @forelse ($saved as $item)
                        @php $prediction = $item->prediction; @endphp
                        <div class="flex items-center gap-3 p-4">
                            <div class="flex -space-x-2">
                                <x-team-crest :team="$prediction->fixture->homeTeam" size="sm" />
                                <x-team-crest :team="$prediction->fixture->awayTeam" size="sm" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('predictions.show', $prediction->fixture) }}" class="truncate text-xs font-semibold text-white hover:text-electric-200">{{ $prediction->fixture->fixtureLabel() }}</a>
                                <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $prediction->market->name }}: {{ $prediction->outcome_label }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-mono text-xs font-semibold text-electric-300">{{ number_format((float) $prediction->probability, 1) }}%</p>
                                <span class="badge mt-1 {{ $prediction->result?->status->badgeClasses() ?? 'border-white/10 bg-white/[0.04] text-slate-400 ring-white/10' }}">{{ $prediction->result?->status->label() ?? __('Pending') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center">
                            <i data-lucide="bookmark" class="mx-auto h-5 w-5 text-slate-600"></i>
                            <p class="mt-2 text-xs text-slate-500">{{ __('No saved predictions yet.') }}</p>
                            <a href="{{ route('predictions.index') }}" class="btn-secondary btn-sm mt-3">{{ __('Browse predictions') }}</a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="surface p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-[16px] font-bold text-white">{{ __('Recent slips') }}</h2>
                    <a href="{{ route('dashboard.slips') }}" class="text-[11px] font-semibold text-electric-300">{{ __('All') }}</a>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse ($slips as $slip)
                        <a href="{{ route('slips.show', $slip->share_token) }}" class="flex items-center justify-between gap-2 rounded-lg border border-white/[0.06] bg-white/[0.02] p-3 transition hover:border-electric-400/25">
                            <div>
                                <p class="text-xs font-semibold text-white">{{ $slip->bookmaker?->name ?? __('Bookmaker') }}</p>
                                <p class="text-[10px] text-slate-500">{{ __(':count picks', ['count' => $slip->selections_count]) }} · {{ $slip->created_at->format('d M') }}</p>
                            </div>
                            <span class="badge {{ $slip->status->badgeClasses() }}">{{ $slip->status->label() }}</span>
                        </a>
                    @empty
                        <p class="py-4 text-center text-[11px] text-slate-500">{{ __('No slips yet. Build one in the prediction builder.') }}</p>
                    @endforelse
                </div>
                <a href="{{ route('builder.index') }}" class="btn-primary btn-sm mt-4 w-full">{{ __('Build a slip') }}</a>
            </div>

            <div class="surface p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="eye" class="h-4 w-4 text-electric-300"></i>
                        <h2 class="font-display text-[16px] font-bold text-white">{{ __('Watchlist next') }}</h2>
                    </div>
                    <a href="{{ route('watchlist.index') }}" class="text-[11px] font-semibold text-electric-300">{{ __('All') }}</a>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse ($watchlist as $fixture)
                        <a href="{{ route('predictions.show', $fixture) }}" class="flex items-center gap-3 rounded-lg border border-white/[0.06] bg-white/[0.02] p-3 transition hover:border-electric-400/25">
                            <div class="flex -space-x-2">
                                <x-team-crest :team="$fixture->homeTeam" size="sm" />
                                <x-team-crest :team="$fixture->awayTeam" size="sm" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-white">{{ $fixture->fixtureLabel() }}</p>
                                <p class="text-[10px] text-slate-500">{{ $fixture->kickoff_at->format('D j M, H:i') }} · {{ $fixture->league->name }}</p>
                            </div>
                        </a>
                    @empty
                        <p class="py-2 text-center text-[11px] text-slate-500">{{ __('No watched fixtures yet.') }}</p>
                        <a href="{{ route('predictions.index') }}" class="btn-secondary btn-sm w-full">{{ __('Add to watchlist') }}</a>
                    @endforelse
                </div>
            </div>

            <div class="surface p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="bell" class="h-4 w-4 text-electric-300"></i>
                        <h2 class="font-display text-[16px] font-bold text-white">{{ __('Notifications') }}</h2>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="text-[11px] font-semibold text-electric-300">{{ __('Inbox') }}</a>
                </div>
                <p class="mt-2 text-[10px] text-slate-500">{{ __(':count unread', ['count' => $unreadNotificationsCount]) }}</p>
                <div class="mt-3 space-y-2">
                    @forelse ($unreadNotifications as $notification)
                        @php $payload = $notification->data; @endphp
                        <a href="{{ data_get($payload, 'url', route('notifications.index')) }}" class="block rounded-lg border border-white/[0.06] bg-white/[0.02] p-3 transition hover:border-electric-400/25">
                            <p class="truncate text-xs font-semibold text-white">{{ data_get($payload, 'fixture', __('Prediction update')) }}</p>
                            <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ data_get($payload, 'market', '') }}{{ data_get($payload, 'outcome') ? ': '.data_get($payload, 'outcome') : '' }}</p>
                            <p class="mt-1 text-[9px] text-slate-600">{{ $notification->created_at->diffForHumans() }}</p>
                        </a>
                    @empty
                        <p class="py-2 text-center text-[11px] text-slate-500">{{ __('You are all caught up.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="surface p-5">
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-check" class="h-4 w-4 text-electric-300"></i>
                    <p class="text-xs font-semibold text-white">{{ __('Your responsible play') }}</p>
                </div>
                <p class="mt-2 text-[11px] leading-relaxed text-slate-500">{{ __('Predictions are statistical estimates. Track your decisions against the long-run record, never a single result.') }}</p>
                <a href="{{ route('responsible-gambling') }}" class="mt-3 inline-flex items-center gap-1 text-[11px] font-semibold text-electric-300">{{ __('Support resources') }} <i data-lucide="arrow-right" class="h-3 w-3"></i></a>
            </div>
        </div>
    </div>
@endsection
