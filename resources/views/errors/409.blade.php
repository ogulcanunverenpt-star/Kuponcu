@include('errors.partials.page', [
    'code' => 409,
    'title' => 'Conflict — Kuponcu',
    'heading' => 'That action conflicts with the current state.',
    'message' => 'Refresh the page to load the latest data, then try again.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Refresh',
])
