@include('errors.partials.page', [
    'code' => 504,
    'title' => 'Gateway timeout — Kuponcu',
    'heading' => 'An upstream service took too long.',
    'message' => 'A service Kuponcu depends on did not respond in time. Please try again.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
