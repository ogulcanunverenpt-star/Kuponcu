@include('errors.partials.page', [
    'code' => 501,
    'title' => 'Not implemented — Kuponcu',
    'heading' => 'This feature is not available yet.',
    'message' => 'The action exists in a newer version of Kuponcu but is not enabled on this server.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Back home',
])
