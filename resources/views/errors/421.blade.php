@include('errors.partials.page', [
    'code' => 421,
    'title' => 'Misdirected request — Kuponcu',
    'heading' => 'That request reached the wrong server.',
    'message' => 'Try again. If it keeps happening, clear your browser cache or use the main Kuponcu address.',
    'actionUrl' => url('/'),
    'actionLabel' => 'Try again',
])
