@include('errors.partials.page', [
    'code' => 507,
    'title' => 'Insufficient storage — Kuponcu',
    'heading' => 'The server is out of storage.',
    'message' => 'Kuponcu could not save the request because storage is full. Please try again later.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
