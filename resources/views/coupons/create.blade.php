@extends('layouts.app')

@section('title', __('Share a coupon').' — Kuponcu')
@section('description', __('Submit your manual coupon for review.'))

@section('content')
    <div class="shell py-5">
        <div class="brand-band rounded-xl px-5 py-4">
            <div class="text-[9px] font-bold uppercase tracking-[0.12em] text-[#9ebbaa]">{{ __('Coupons') }}</div>
            <h1 class="mt-1 font-display text-[26px] font-bold tracking-[-0.03em] text-[#f7f5ee]">{{ __('Share a manual coupon') }}</h1>
            <p class="mt-1 text-xs text-[#9ebbaa]">{{ __('Submissions are reviewed by an admin before they are published.') }}</p>
        </div>

        <form method="POST" action="{{ route('coupons.store') }}" class="surface mt-3 grid gap-4 p-5" id="manual-coupon-form">
            @csrf

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <label class="label" for="title">{{ __('Title (optional)') }}</label>
                    <input id="title" name="title" maxlength="120" value="{{ old('title') }}" class="input h-9 text-xs">
                </div>
                <div>
                    <label class="label" for="total_odds">{{ __('Total odds') }}</label>
                    <input id="total_odds" name="total_odds" type="number" step="0.01" min="{{ $minOdds }}" max="{{ $maxOdds }}" value="{{ old('total_odds') }}" required class="input h-9 text-xs">
                </div>
                <div>
                    <label class="label" for="stake">{{ __('Stake (optional)') }}</label>
                    <input id="stake" name="stake" type="number" step="0.01" min="0" value="{{ old('stake') }}" class="input h-9 text-xs">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <span class="label">{{ __('Selections (up to :max)', ['max' => $maxLegs]) }}</span>
                    <button type="button" data-add-leg class="btn-secondary btn-sm"><i data-lucide="plus" class="h-3.5 w-3.5"></i> {{ __('Add selection') }}</button>
                </div>
                <div class="mt-2 grid gap-2" data-legs>
                    @foreach ((old('items') ?: [['prediction_id' => '']]) as $item)
                        @include('coupons.partials.leg', ['index' => $loop->index, 'item' => $item])
                    @endforeach
                </div>
                @if ($predictionsByFixture->isEmpty())
                    <p class="mt-2 text-xs text-slate-500">{{ __('There are no upcoming matches open for selections right now.') }}</p>
                @endif
            </div>

            @if ($errors->any())
                <div class="rounded-lg border border-red-400/30 bg-red-500/10 p-3 text-xs text-red-200">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="flex justify-end">
                <button type="submit" class="btn-primary" @disabled($predictionsByFixture->isEmpty())>{{ __('Submit for review') }}</button>
            </div>
        </form>

        <div class="surface mt-3 p-5">
            <h2 class="font-display text-base font-bold text-white">{{ __('Your recent submissions') }}</h2>
            <div class="mt-3 divide-y divide-white/[0.05] text-xs">
                @forelse ($myCoupons as $coupon)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="text-slate-300">{{ $coupon->title ?: __('Coupon #:id', ['id' => $coupon->id]) }} · {{ trans_choice('{1} :count selection|[2,*] :count selections', $coupon->items->count()) }} · {{ __('odds') }} {{ number_format((float) $coupon->total_odds, 2) }}</span>
                        <span class="rounded-full border border-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.1em] text-slate-300">{{ __($coupon->status->value) }}</span>
                        @if ($coupon->status === \App\Enums\CouponStatus::Approved)
                            <span class="rounded-full border border-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.1em] text-slate-300">{{ __($coupon->result->value) }}</span>
                            <div class="w-full">
                                @include('coupons.partials.result-form', ['coupon' => $coupon])
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-500">{{ __('You have not submitted any coupons yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>

    <template id="manual-leg-template">
        @include('coupons.partials.leg', ['index' => 0, 'item' => []])
    </template>

    <script>
        (() => {
            const form = document.getElementById('manual-coupon-form');
            const legs = form.querySelector('[data-legs]');
            const template = document.getElementById('manual-leg-template');
            const maxLegs = {{ (int) $maxLegs }};

            const reindex = () => {
                legs.querySelectorAll('[data-leg]').forEach((row, index) => {
                    row.querySelectorAll('[data-name]').forEach((field) => {
                        field.name = `items[${index}][${field.dataset.name}]`;
                    });
                });
            };

            form.querySelector('[data-add-leg]').addEventListener('click', () => {
                if (legs.querySelectorAll('[data-leg]').length >= maxLegs) {
                    return;
                }
                legs.appendChild(template.content.cloneNode(true));
                reindex();
            });

            legs.addEventListener('click', (event) => {
                if (!event.target.matches('[data-remove-leg]')) {
                    return;
                }
                if (legs.querySelectorAll('[data-leg]').length > 1) {
                    event.target.closest('[data-leg]').remove();
                    reindex();
                }
            });

            reindex();
        })();
    </script>
@endsection
