@include('errors.partials.page', [
    'code' => 511,
    'title' => 'Network authentication required — Kuponcu',
    'heading' => 'Your network needs authentication.',
    'message' => 'Sign in to the network or Wi-Fi portal, then return to Kuponcu.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
