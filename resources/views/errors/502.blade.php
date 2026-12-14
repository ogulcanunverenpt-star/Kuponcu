@include('errors.partials.page', [
    'code' => 502,
    'title' => 'Bad gateway — Kuponcu',
    'heading' => 'An upstream service returned an invalid response.',
    'message' => 'A service Kuponcu depends on is having trouble. Please try again in a moment.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
