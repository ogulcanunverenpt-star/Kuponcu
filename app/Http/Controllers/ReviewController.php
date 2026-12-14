<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Each member has one review; submitting again replaces the previous one.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:500'],
        ]);

        Review::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'body' => $data['body'] ?? null],
        );

        return redirect()->to(route('home').'#reviews')->with('success', __('Thanks for your review.'));
    }
}
