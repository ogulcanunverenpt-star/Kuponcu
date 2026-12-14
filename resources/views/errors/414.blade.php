@include('errors.partials.page', [
    'code' => 414,
    'title' => 'URI too long — Kuponcu',
    'heading' => 'That link is too long.',
    'message' => 'The address contains more data than Kuponcu can process. Shorten the link and try again.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Back home',
])
