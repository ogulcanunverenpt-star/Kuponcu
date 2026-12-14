@include('errors.partials.page', [
    'code' => 510,
    'title' => 'Not extended — Kuponcu',
    'heading' => 'The request needs additional extensions.',
    'message' => 'The server needs more information to complete this request. Try again from the main site.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Back home',
])
