@include('errors.partials.page', [
    'code' => 407,
    'title' => 'Proxy authentication required — Kuponcu',
    'heading' => 'Your network needs authentication.',
    'message' => 'The proxy between your device and Kuponcu requires credentials before the request can continue.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
