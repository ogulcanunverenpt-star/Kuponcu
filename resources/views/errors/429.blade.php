@include('errors.partials.page', [
    'code' => 429,
    'title' => 'Too many requests — Kuponcu',
    'heading' => 'Give it a moment.',
    'message' => 'Too many requests arrived at once. Wait a few seconds, then try again.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Back home',
    'secondaryUrl' => url('/predictions'),
    'secondaryLabel' => 'Browse predictions',
])
