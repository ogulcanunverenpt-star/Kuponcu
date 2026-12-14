@extends('layouts.dashboard')

@section('title', $post->exists ? __('Edit post') : __('New post'))

@section('dashboard')
    <div class="flex items-center gap-3">
        <a href="{{ route('dashboard.posts.index') }}" class="icon-btn h-8 w-8"><i data-lucide="arrow-left" class="h-4 w-4"></i></a>
        <h2 class="font-display text-[21px] font-bold text-white">{{ $post->exists ? __('Edit post') : __('New post') }}</h2>
    </div>

    <form method="POST" action="{{ $post->exists ? route('dashboard.posts.update', $post) : route('dashboard.posts.store') }}" class="surface mt-5 p-5">
        @csrf
        @if ($post->exists) @method('PATCH') @endif
        @include('blog.partials.fields')
        <div class="mt-4 flex justify-end gap-2">
            <a href="{{ route('dashboard.posts.index') }}" class="btn-secondary btn-sm">{{ __('Cancel') }}</a>
            <button class="btn-primary btn-sm">{{ __('Save post') }}</button>
        </div>
    </form>
@endsection
