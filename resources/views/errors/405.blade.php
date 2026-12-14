@include('errors.partials.page', [
    'code' => 405,
    'title' => 'Method not allowed — Kuponcu',
    'heading' => 'That action is not supported here.',
    'message' => 'The page was opened with a request type Kuponcu does not support. Go back and try again.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Back home',
    'secondaryUrl' => url('/predictions'),
    'secondaryLabel' => 'Browse predictions',
])
