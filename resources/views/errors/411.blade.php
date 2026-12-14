@include('errors.partials.page', [
    'code' => 411,
    'title' => 'Length required — Kuponcu',
    'heading' => 'The request needs a valid length.',
    'message' => 'The browser did not include the information Kuponcu needs to process this request.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
