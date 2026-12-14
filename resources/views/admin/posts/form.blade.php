@extends('layouts.admin')
@section('title', $post->exists ? 'Edit post' : 'New post')
@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.posts.index') }}" class="icon-btn h-8 w-8"><i data-lucide="arrow-left" class="h-4 w-4"></i></a>
            <h2 class="font-display text-xl font-bold text-slate-100">{{ $post->exists ? 'Edit post' : 'New post' }}</h2>
        </div>

        <form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="surface mt-4 p-5">
            @csrf
            @if ($post->exists) @method('PATCH') @endif
            @include('blog.partials.fields')
            <div class="mt-4 flex justify-end"><button class="btn-primary btn-sm">Save post</button></div>
        </form>
    </div>
@endsection
