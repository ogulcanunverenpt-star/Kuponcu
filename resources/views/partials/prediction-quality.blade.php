@props(['quality', 'compact' => false])

<section
    class="{{ $compact ? 'mt-1.5' : 'surface p-4' }}"
    data-prediction-quality
    data-sample-coverage="{{ $quality['sample_size']['coverage_percent'] }}"
    data-experimental="{{ $quality['experimental'] ? 'true' : 'false' }}"
    data-stats-available="{{ $quality['availability']['statistics'] ? 'true' : 'false' }}"
    data-xg-available="{{ $quality['availability']['xg'] ? 'true' : 'false' }}"
    data-odds-available="{{ $quality['availability']['odds'] ? 'true' : 'false' }}"
>
    @if ($compact)
        <p class="text-[8px] text-slate-500">
            {{ __(':label data', ['label' => $quality['sample_size']['label']]) }} · {{ $quality['sample_size']['total'] }}/{{ $quality['sample_size']['target'] }} {{ __('form entries') }}
            @if ($quality['experimental'])
                · {{ __('Experimental') }}
            @endif
        </p>
    @else
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[9px] font-bold uppercase tracking-[0.08em] text-slate-500">{{ __('Data quality') }}</p>
                <h2 class="mt-1 font-display text-base font-bold text-slate-100">{{ __(':label sample coverage', ['label' => $quality['sample_size']['label']]) }}</h2>
            </div>
            <span class="rounded-full bg-[#edf4ee] px-2 py-1 text-[8px] font-bold uppercase tracking-[0.05em] text-[#1d7047]">{{ number_format($quality['sample_size']['coverage_percent'], 0) }}%</span>
        </div>
        <p class="mt-2 text-[10px] leading-relaxed text-slate-500">{{ $quality['summary'] }}</p>
        <div class="mt-3 flex flex-wrap gap-1.5 text-[8px] font-semibold uppercase tracking-[0.04em]">
            <span class="{{ $quality['availability']['statistics'] ? 'bg-[#edf4ee] text-[#1d7047]' : 'bg-[#f3f4f1] text-slate-500' }} rounded-full px-2 py-1">{{ __('Stats') }} {{ $quality['availability']['statistics'] ? __('available') : __('missing') }}</span>
            <span class="{{ $quality['availability']['xg'] ? 'bg-[#edf4ee] text-[#1d7047]' : 'bg-[#f3f4f1] text-slate-500' }} rounded-full px-2 py-1">xG {{ $quality['availability']['xg'] ? __('available') : __('missing') }}</span>
            <span class="{{ $quality['availability']['odds'] ? 'bg-[#edf4ee] text-[#1d7047]' : 'bg-[#f3f4f1] text-slate-500' }} rounded-full px-2 py-1">{{ __('Odds') }} {{ $quality['availability']['odds'] ? __('available') : __('missing') }}</span>
            @if ($quality['experimental'])
                <span class="rounded-full bg-[#f6efdf] px-2 py-1 text-amber-700">{{ __('Experimental') }}</span>
            @endif
        </div>
        @if ($quality['factors'])
            <ul class="mt-3 space-y-1.5 text-[10px] leading-relaxed text-slate-500">
                @foreach ($quality['factors'] as $factor)
                    <li class="flex gap-2"><span class="mt-1 h-1 w-1 shrink-0 rounded-full bg-[#1f7a4d]"></span><span>{{ $factor }}</span></li>
                @endforeach
            </ul>
        @endif
    @endif
</section>
