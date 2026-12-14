{{-- One selection row. Names are reindexed by the create page script when rows are added or removed. --}}
<div class="grid gap-2 sm:grid-cols-[1fr_auto]" data-leg>
    <select data-name="prediction_id" name="items[{{ $index }}][prediction_id]" required class="select h-9 text-xs">
        <option value="">{{ __('Select a match and selection') }}</option>
        @foreach ($predictionsByFixture as $fixturePredictions)
            @php($fixture = $fixturePredictions->first()->fixture)
            <optgroup label="{{ $fixture->fixtureLabel() }} · {{ $fixture->kickoff_at->format('d M H:i') }}">
                @foreach ($fixturePredictions as $prediction)
                    <option value="{{ $prediction->id }}" @selected((string) ($item['prediction_id'] ?? '') === (string) $prediction->id)>
                        {{ $prediction->market->name }}: {{ $prediction->outcome_label }} ({{ number_format((float) $prediction->probability, 0) }}%)
                    </option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    <button type="button" data-remove-leg class="btn-secondary btn-sm h-9">{{ __('Remove') }}</button>
</div>
