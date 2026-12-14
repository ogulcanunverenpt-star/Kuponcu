@extends('layouts.dashboard')

@section('title', __('Saved filters'))

@section('dashboard')
    @php
        $value = fn (string $key) => old("filters.$key", $currentFilters[$key] ?? '');
        $hasCurrentFilters = count(array_filter($currentFilters, fn ($item) => filled($item))) > 0;
        $dateLabels = ['' => __('Any date'), 'today' => __('Today'), 'tomorrow' => __('Tomorrow'), 'weekend' => __('This weekend'), 'custom' => __('Custom date')];
        $confidenceLabels = ['' => __('Any confidence'), 'high' => __('High confidence'), 'medium' => __('Medium confidence'), 'low' => __('Lower confidence')];
        $presets = [
            [__('High confidence'), route('predictions.index', ['confidence' => 'high']), 'sparkles'],
            [__('Today'), route('predictions.index', ['date' => 'today']), 'calendar-days'],
            [__('This weekend'), route('predictions.index', ['date' => 'weekend']), 'calendar-days'],
            [__('Both teams to score'), route('predictions.index', ['market' => 'btts']), 'target'],
        ];
    @endphp

    <div class="rounded-2xl border border-white/[0.07] bg-gradient-to-br from-[#103d2a] via-[#0d3323] to-[#0a2a1d] p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-mono text-[9px] font-bold uppercase tracking-[0.18em] text-[#9ebbaa]">{{ __('Prediction desk') }}</p>
                <h1 class="mt-2 font-display text-[24px] font-bold tracking-[-0.03em] text-[#f7f5ee]">{{ __('Saved filters') }}</h1>
                <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-[#aec7b8]">{{ __('Save the views you use most. Apply a set to jump straight back to the same leagues, markets and confidence levels.') }}</p>
            </div>
            <a href="{{ route('predictions.index') }}" class="btn-secondary btn-sm shrink-0 bg-white/[0.06] text-[#e8f0e8] ring-white/10 hover:bg-white/[0.1]"><i data-lucide="search" class="h-3.5 w-3.5"></i> {{ __('Open prediction desk') }}</a>
        </div>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        <div class="surface flex items-center gap-3 p-4">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-electric-400/10 text-electric-300"><i data-lucide="bookmark" class="h-4 w-4"></i></span>
            <div><p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-slate-500">{{ __('Saved filters') }}</p><p class="mt-1 font-display text-xl font-bold text-white">{{ number_format($savedFilters->total()) }}</p></div>
        </div>
        <div class="surface flex items-center gap-3 p-4">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-sky-400/10 text-sky-300"><i data-lucide="calendar-days" class="h-4 w-4"></i></span>
            <div><p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-slate-500">{{ __('Custom date') }}</p><p class="mt-1 text-sm font-semibold text-white">{{ $dateLabels[$value('date')] ?? __('Any date') }}</p></div>
        </div>
        <div class="surface flex items-center gap-3 p-4">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-amber-400/10 text-amber-300"><i data-lucide="gauge" class="h-4 w-4"></i></span>
            <div><p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-slate-500">{{ __('Confidence') }}</p><p class="mt-1 text-sm font-semibold text-white">{{ $confidenceLabels[$value('confidence')] ?? __('Any confidence') }}</p></div>
        </div>
    </div>

    <div class="mt-4 surface p-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="mr-1 font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('Quick views') }}</span>
            @foreach ($presets as [$label, $url, $icon])
                <a href="{{ $url }}" class="inline-flex items-center gap-1.5 rounded-lg border border-white/[0.07] bg-white/[0.025] px-2.5 py-1.5 text-[10px] font-semibold text-slate-400 transition hover:border-electric-400/25 hover:text-electric-300"><i data-lucide="{{ $icon }}" class="h-3 w-3"></i> {{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-[0.8fr_1.2fr] xl:items-start">
        <form method="POST" action="{{ route('saved-filters.store') }}" class="surface p-5" id="save-filter">
            @csrf
            <div class="flex items-start gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-electric-400/10 text-electric-300"><i data-lucide="list-filter" class="h-4 w-4"></i></span>
                <div>
                    <h2 class="font-display text-lg font-bold text-white">{{ __('Save a filter set') }}</h2>
                    <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500">{{ __('Name this combination, then reuse it in one click.') }}</p>
                </div>
            </div>

            @if ($hasCurrentFilters)
                <div class="mt-3 rounded-lg border border-electric-400/20 bg-electric-400/[0.06] px-3 py-2 text-[10px] text-electric-200">
                    {{ __('Prefilled from the prediction view you just came from.') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-3 rounded-lg border border-rose-400/25 bg-rose-500/10 p-3 text-[10px] text-rose-200">{{ $errors->first() }}</div>
            @endif

            <div class="mt-4">
                <label class="label" for="saved_filter_name">{{ __('Name') }}</label>
                <input id="saved_filter_name" name="name" class="input" maxlength="80" required value="{{ old('name') }}" placeholder="{{ __('e.g. Weekend high confidence') }}">
            </div>

            <div class="mt-4 border-t border-white/[0.06] pt-4">
                <p class="font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('Search & competition') }}</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="saved_filter_query">{{ __('Team or league') }}</label>
                        <input id="saved_filter_query" name="filters[q]" class="input" maxlength="100" value="{{ $value('q') }}" placeholder="{{ __('Search') }}">
                    </div>
                    <div>
                        <label class="label" for="saved_filter_league">{{ __('League') }}</label>
                        <select id="saved_filter_league" name="filters[league]" class="select">
                            <option value="">{{ __('All leagues') }}</option>
                            @foreach ($leagues as $league)
                                <option value="{{ $league->id }}" @selected((string) $value('league') === (string) $league->id)>{{ $league->filterLabel() }} ({{ $league->matches_count }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="mt-4 border-t border-white/[0.06] pt-4">
                <p class="font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('Market & confidence') }}</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="saved_filter_market">{{ __('Market') }}</label>
                        <select id="saved_filter_market" name="filters[market]" class="select">
                            <option value="">{{ __('All markets') }}</option>
                            @foreach ($markets as $market)
                                <option value="{{ $market->code }}" @selected($value('market') === $market->code)>{{ $market->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="saved_filter_confidence">{{ __('Confidence') }}</label>
                        <select id="saved_filter_confidence" name="filters[confidence]" class="select">
                            <option value="">{{ __('Any confidence') }}</option>
                            @foreach (['high' => __('High'), 'medium' => __('Medium'), 'low' => __('Low')] as $key => $label)
                                <option value="{{ $key }}" @selected($value('confidence') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="mt-4 border-t border-white/[0.06] pt-4">
                <p class="font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('Date window') }}</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="saved_filter_date">{{ __('When') }}</label>
                        <select id="saved_filter_date" name="filters[date]" class="select">
                            @foreach ($dateLabels as $key => $label)
                                <option value="{{ $key }}" @selected($value('date') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="saved_filter_custom_date">{{ __('Exact date') }}</label>
                        <input id="saved_filter_custom_date" type="date" name="filters[custom_date]" class="input" value="{{ $value('custom_date') }}">
                    </div>
                </div>
            </div>

            <button class="btn-primary btn-sm mt-5 w-full"><i data-lucide="bookmark" class="h-3.5 w-3.5"></i> {{ __('Save filter') }}</button>
            <p class="mt-2 text-center text-[9px] text-slate-600">{{ __('Saved sets are private to your account.') }}</p>
        </form>

        <div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold text-white">{{ __('Your filter sets') }}</h2>
                    <p class="mt-1 text-[11px] text-slate-500">{{ __(':count saved · apply a set to the live prediction desk.', ['count' => $savedFilters->total()]) }}</p>
                </div>
                <a href="#save-filter" class="btn-ghost btn-sm text-slate-400"><i data-lucide="plus" class="h-3.5 w-3.5"></i> {{ __('New filter') }}</a>
            </div>

            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @forelse ($savedFilters as $savedFilter)
                    @php
                        $filterRows = array_filter($savedFilter->filters, fn ($item) => filled($item));
                        $leagueName = isset($savedFilter->filters['league']) ? $leagues->firstWhere('id', (int) $savedFilter->filters['league'])?->name : null;
                        $marketName = isset($savedFilter->filters['market']) ? $markets->firstWhere('code', $savedFilter->filters['market'])?->name : null;
                    @endphp
                    <article class="surface flex flex-col p-4">
                        <div class="flex items-start gap-3">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-white/[0.07] bg-white/[0.03] text-electric-300"><i data-lucide="filter" class="h-3.5 w-3.5"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-white">{{ $savedFilter->name }}</p>
                                <p class="mt-0.5 text-[9px] text-slate-600">{{ __('Saved') }} {{ $savedFilter->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="mt-3 flex flex-1 flex-wrap content-start gap-1.5">
                            @if ($leagueName)<span class="badge border-white/10 bg-white/[0.04] text-slate-300">{{ $leagueName }}</span>@endif
                            @if ($marketName)<span class="badge border-white/10 bg-white/[0.04] text-slate-300">{{ $marketName }}</span>@endif
                            @if (filled($savedFilter->filters['confidence'] ?? null))<span class="badge border-electric-400/20 bg-electric-400/10 text-electric-300">{{ __(':level confidence', ['level' => ucfirst($savedFilter->filters['confidence'])]) }}</span>@endif
                            @if (filled($savedFilter->filters['date'] ?? null))<span class="badge border-sky-400/20 bg-sky-400/10 text-sky-300">{{ $dateLabels[$savedFilter->filters['date']] ?? $savedFilter->filters['date'] }}</span>@endif
                            @if (filled($savedFilter->filters['custom_date'] ?? null))<span class="badge border-sky-400/20 bg-sky-400/10 text-sky-300">{{ $savedFilter->filters['custom_date'] }}</span>@endif
                            @if (filled($savedFilter->filters['q'] ?? null))<span class="badge border-white/10 bg-white/[0.04] text-slate-300">“{{ $savedFilter->filters['q'] }}”</span>@endif
                            @if ($filterRows === [])<span class="text-[10px] text-slate-500">{{ __('No filters set') }}</span>@endif
                        </div>
                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-white/[0.06] pt-3">
                            <a href="{{ route('predictions.index', array_filter($savedFilter->filters)) }}" class="btn-secondary btn-sm flex-1">{{ __('Apply filter') }}</a>
                            <form method="POST" action="{{ route('saved-filters.destroy', $savedFilter) }}">
                                @csrf
                                @method('DELETE')
                                <button class="icon-btn h-8 w-8 hover:border-rose-400/30 hover:text-rose-300" aria-label="{{ __('Delete :name', ['name' => $savedFilter->name]) }}" title="{{ __('Delete') }}"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="surface p-10 text-center md:col-span-2">
                        <i data-lucide="list-filter" class="mx-auto h-6 w-6 text-slate-600"></i>
                        <p class="mt-3 text-sm font-semibold text-slate-300">{{ __('No saved filters yet') }}</p>
                        <p class="mt-1 text-[11px] text-slate-500">{{ __('Build a view on the prediction desk, then save it from here for one-click reuse.') }}</p>
                        <a href="{{ route('predictions.index') }}" class="btn-secondary btn-sm mt-4">{{ __('Browse predictions') }}</a>
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $savedFilters->links() }}</div>
        </div>
    </div>
@endsection
