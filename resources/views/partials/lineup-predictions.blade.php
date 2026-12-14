@php
    $boardLabels = [
        'title' => __('Starting XI prediction'),
        'intro' => __('Pick 11 players you think will start. Each correct starter earns Elo; a perfect XI earns a bonus.'),
        'closed' => __('Lineup predictions are closed for this match.'),
        'signIn' => __('Sign in to predict the starting XI.'),
        'squadUnavailable' => __('The squad for this team is not available yet.'),
        'formation' => __('Formation'),
        'selected' => __('Selected'),
        'clear' => __('Clear'),
        'save' => __('Save prediction'),
        'search' => __('Search players'),
        'goalkeeper' => __('GK'),
        'defender' => __('DEF'),
        'midfielder' => __('MID'),
        'attacker' => __('FWD'),
    ];
@endphp

<section id="lineup-predictions" class="mt-8">
    <div class="surface p-4">
        <h2 class="font-display text-lg font-bold text-slate-100">{{ __('Starting XI prediction') }}</h2>
        <p class="mt-1 text-xs text-slate-500">{{ __('Predictions lock at kick-off.') }}</p>

        <div
            data-lineup-board
            data-config="{{ json_encode(['board' => $lineupBoard, 'labels' => $boardLabels, 'csrf' => csrf_token(), 'authenticated' => auth()->check()]) }}"
            class="mt-4 min-h-40"
        >
            <noscript>{{ __('JavaScript is required to build a lineup.') }}</noscript>
        </div>
    </div>

    <div class="mt-6 grid gap-3">
        <h3 class="font-display text-base font-bold text-slate-100">{{ __('Member lineups') }} ({{ $lineupPredictions->count() }})</h3>

        @forelse ($lineupPredictions as $lineupPrediction)
            <div class="surface p-4" id="lineup-prediction-{{ $lineupPrediction->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-slate-200">
                        {{ $lineupPrediction->user?->name ?? __('Deleted user') }}
                        <span class="font-normal text-slate-500">· {{ $lineupPrediction->team?->name }} · {{ $lineupPrediction->formation }}</span>
                    </p>
                    @if ($lineupPrediction->settled_at)
                        <span class="text-xs font-semibold text-electric-200">
                            {{ __(':correct of 11 correct', ['correct' => $lineupPrediction->correct_count]) }} · {{ __('+:elo Elo', ['elo' => $lineupPrediction->elo_delta]) }}
                        </span>
                    @else
                        <span class="text-xs text-slate-500">{{ __('Waiting for the official lineup') }}</span>
                    @endif
                </div>

                <p class="mt-2 text-xs text-slate-400">{{ collect($lineupPrediction->players)->pluck('name')->implode(', ') }}</p>

                <div class="mt-3 grid gap-2">
                    @forelse ($lineupPrediction->comments as $comment)
                        <div class="rounded-lg border border-white/5 p-2">
                            <p class="text-xs font-semibold text-slate-200">{{ $comment->user?->name ?? __('Deleted user') }} <span class="font-normal text-slate-500">· {{ $comment->created_at->diffForHumans() }}</span></p>
                            <p class="mt-1 whitespace-pre-line text-xs text-slate-300">{{ $comment->body }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">{{ __('No comments yet. Be the first to comment.') }}</p>
                    @endforelse
                </div>

                @auth
                    <form method="POST" action="{{ route('lineup-predictions.comments.store', $lineupPrediction) }}" class="mt-3 grid gap-2">
                        @csrf
                        <textarea name="body" rows="2" required maxlength="1000" class="input" placeholder="{{ __('Share your thoughts') }}"></textarea>
                        <div class="flex justify-end"><button class="btn-primary btn-sm">{{ __('Post comment') }}</button></div>
                    </form>
                @endauth
            </div>
        @empty
            <x-empty-state icon="users" title="{{ __('No lineup predictions yet') }}" description="{{ __('Be the first to predict this starting XI.') }}" />
        @endforelse
    </div>
</section>
