@extends('layouts.app')

@section('content')
    <div class="shell py-8 sm:py-10">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-electric-400/25 via-electric-500/10 to-transparent text-lg font-bold text-electric-200 ring-1 ring-electric-400/20">
                    {{ auth()->user()->initials() }}
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Member workspace') }}</p>
                    <h1 class="mt-1 font-display text-[25px] font-bold tracking-tight text-white">{{ auth()->user()->name }}</h1>
                    <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <div class="member-heading-actions flex items-center gap-2">
                <a href="{{ route('builder.index') }}" class="btn-secondary btn-sm"><i data-lucide="layers" class="h-3.5 w-3.5"></i> {{ __('Open builder') }}</a>
                <a href="{{ route('predictions.index') }}" class="btn-primary btn-sm"><i data-lucide="sparkles" class="h-3.5 w-3.5"></i> {{ __('Explore picks') }}</a>
            </div>
        </div>

        <nav class="dashboard-tabs mt-6 flex gap-1 overflow-x-auto rounded-xl border border-white/[0.07] bg-white/[0.025] p-1.5">
            @foreach ([
                ['route' => 'dashboard', 'label' => __('Overview'), 'icon' => 'layout-dashboard', 'match' => 'dashboard'],
                ['route' => 'dashboard.saved', 'label' => __('Saved'), 'icon' => 'bookmark', 'match' => 'dashboard.saved*'],
                ['route' => 'watchlist.index', 'label' => __('Watchlist'), 'icon' => 'eye', 'match' => 'watchlist.*'],
                ['route' => 'saved-filters.index', 'label' => __('Filters'), 'icon' => 'list-filter', 'match' => 'saved-filters.*'],
                ['route' => 'dashboard.history', 'label' => __('My history'), 'icon' => 'clock', 'match' => 'dashboard.history'],
                ['route' => 'dashboard.transactions', 'label' => __('Payments'), 'icon' => 'receipt', 'match' => 'dashboard.transactions'],
                ['route' => 'dashboard.slips', 'label' => __('Betting slips'), 'icon' => 'file-text', 'match' => 'dashboard.slips'],
                ['route' => 'dashboard.posts.index', 'label' => __('My posts'), 'icon' => 'pen-line', 'match' => 'dashboard.posts.*'],
                ['route' => 'notifications.index', 'label' => __('Notifications'), 'icon' => 'bell', 'match' => 'notifications.*'],
                ['route' => 'profile.edit', 'label' => __('Profile'), 'icon' => 'settings', 'match' => 'profile.*'],
            ] as $item)
                <a href="{{ route($item['route']) }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ request()->routeIs($item['match']) ? 'bg-electric-400/10 text-electric-300 ring-1 ring-inset ring-electric-400/20' : 'text-slate-400 hover:bg-white/[0.05] hover:text-white' }}">
                    <i data-lucide="{{ $item['icon'] }}" class="h-3.5 w-3.5"></i> {{ $item['label'] }}
                </a>
            @endforeach
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="ml-auto inline-flex shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold text-electric-300 transition hover:bg-electric-400/10">
                    <i data-lucide="shield" class="h-3.5 w-3.5"></i> {{ __('Admin') }}
                </a>
            @endif
        </nav>

        <div class="mt-7">
            @yield('dashboard')
        </div>
    </div>
@endsection
