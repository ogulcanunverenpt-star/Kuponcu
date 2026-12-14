@include('errors.partials.page', [
    'code' => 402,
    'title' => 'Payment required — Kuponcu',
    'heading' => 'This area needs an active plan.',
    'message' => 'Choose a plan to unlock this part of Kuponcu, or sign in with an account that already has access.',
    'actionUrl' => url('/pricing'),
    'actionLabel' => 'View plans',
    'secondaryUrl' => url('/'),
    'secondaryLabel' => 'Back home',
])
