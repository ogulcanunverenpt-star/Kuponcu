@extends('layouts.dashboard')

@section('title', __('Notification preferences'))

@section('dashboard')
    <form method="POST" action="{{ route('notification-preferences.update') }}" class="surface mx-auto max-w-3xl p-5 sm:p-6">
        @csrf
        @method('PATCH')

        <div>
            <p class="kicker">{{ __('Preferences') }}</p>
            <h1 class="mt-2 font-display text-xl font-bold text-white">{{ __('Notifications') }}</h1>
            <p class="mt-1 text-xs text-slate-500">{{ __('Choose the updates that are useful to you and when your daily digest arrives.') }}</p>
        </div>

        <div class="mt-6 divide-y divide-white/[0.06]">
            @foreach ([
                'email_predictions' => [__('Prediction emails'), __('Get an email when a prediction is published.')],
                'email_results' => [__('Result emails'), __('Get an email when a prediction settles.')],
                'email_digest' => [__('Daily digest'), __('Receive a daily summary of picks matching your follows and watchlist.')],
                'push_predictions' => [__('Prediction push alerts'), __('Allow browser alerts for published predictions.')],
                'push_results' => [__('Result push alerts'), __('Allow browser alerts when predictions settle.')],
                'responsible_play_reminders' => [__('Responsible play reminders'), __('Receive the responsible-play reminders configured for your account.')],
            ] as $field => [$label, $description])
                <label class="flex cursor-pointer items-center justify-between gap-5 py-4" for="{{ $field }}">
                    <span>
                        <span class="block text-xs font-semibold text-white">{{ $label }}</span>
                        <span class="mt-1 block text-[11px] text-slate-500">{{ $description }}</span>
                    </span>
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1"
                        @checked((bool) old($field, $preferences->$field))
                        class="h-4 w-4 rounded border-white/15 bg-slate-900 text-electric-400">
                </label>
            @endforeach
        </div>

        <div class="mt-4 max-w-xs">
            <label class="label" for="digest_hour">{{ __('Digest hour') }}</label>
            <select id="digest_hour" name="digest_hour" class="select">
                @for ($hour = 0; $hour < 24; $hour++)
                    <option value="{{ $hour }}" @selected((int) old('digest_hour', $preferences->digest_hour) === $hour)>
                        {{ str_pad((string) $hour, 2, '0', STR_PAD_LEFT) }}:00 {{ __('(your timezone)') }}
                    </option>
                @endfor
            </select>
            <p class="mt-1 text-[10px] text-slate-500">{{ __('Your timezone is :timezone.', ['timezone' => auth()->user()->timezone]) }}</p>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="btn-primary btn-sm">{{ __('Save preferences') }}</button>
        </div>
    </form>

    @include('dashboard.partials.push-notifications')
@endsection
