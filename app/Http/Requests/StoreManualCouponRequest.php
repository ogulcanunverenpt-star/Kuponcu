<?php

namespace App\Http\Requests;

use App\Models\Fixture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'total_odds' => [
                'required',
                'numeric',
                'min:'.config('coupons.manual.min_odds'),
                'max:'.config('coupons.manual.max_odds'),
            ],
            'stake' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'items' => ['required', 'array', 'min:1', 'max:'.config('coupons.manual.max_legs')],
            'items.*.prediction_id' => [
                'required',
                Rule::exists('predictions', 'id')
                    ->whereIn('fixture_id', Fixture::query()->openForPredictions()->select('id')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.prediction_id' => 'selection',
        ];
    }
}
