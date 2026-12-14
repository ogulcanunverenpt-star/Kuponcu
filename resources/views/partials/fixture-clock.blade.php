@php
    $status = $fixture->status;
    $minute = $fixture->minute !== null ? (int) $fixture->minute : null;
    $isLive = $status->isLive();
    $isHalfTime = $status === \App\Enums\FixtureStatus::Halftime;
    $isFinished = $status->isFinished();
    $remaining = $isLive && $minute !== null ? max(0, 90 - min(90, $minute)) : null;
    $liveLabel = $isHalfTime
        ? __('HT')
        : ($minute !== null ? ($minute > 90 ? '90+'.($minute - 90)."'" : $minute."'") : __('Live'));

    $countdown = null;
    if (! $isLive && ! $isFinished && $fixture->kickoff_at->isFuture()) {
        $seconds = now()->diffInSeconds($fixture->kickoff_at, false);
        $hours = intdiv(max(0, $seconds), 3600);
        $minutes = intdiv(max(0, $seconds) % 3600, 60);
        $countdown = $hours > 0
            ? ($minutes > 0
                ? __('in :hours h :minutes m', ['hours' => $hours, 'minutes' => $minutes])
                : __('in :hours h', ['hours' => $hours]))
            : __('in :minutes m', ['minutes' => max(1, $minutes)]);
    }
@endphp

@if ($isLive)
    <span class="inline-flex items-center gap-1 text-rose-500">
        <span class="h-1 w-1 rounded-full bg-rose-500"></span>
        {{ $liveLabel }}
        @if ($remaining !== null && ! $isHalfTime)
            <span class="text-rose-400/80">· {{ __(':minutes\' left', ['minutes' => $remaining]) }}</span>
        @endif
    </span>
@elseif ($isFinished)
    <span class="text-slate-500">{{ __('FT') }}</span>
@else
    <span>{{ $fixture->kickoff_at->format($dateFormat ?? 'D H:i') }}</span>
    @if (($withCountdown ?? true) && $countdown)
        <span class="text-slate-500">· {{ $countdown }}</span>
    @endif
@endif
