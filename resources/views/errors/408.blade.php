@include('errors.partials.page', [
    'code' => 408,
    'title' => 'Request timeout — Kuponcu',
    'heading' => 'That request took too long.',
    'message' => 'The request timed out before it finished. Check your connection and try again.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
