@extends('layouts.app')

@section('title', __('Blog').' — Kuponcu')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-white">{{ __('Blog') }}</h1>
                <p class="mt-1 text-xs text-slate-500">{{ __('Articles, analysis and news from the Kuponcu team and members.') }}</p>
            </div>
            @auth
                <a href="{{ route('dashboard.posts.create') }}" class="btn-secondary btn-sm"><i data-lucide="pen-line" class="h-3.5 w-3.5"></i> {{ __('Write a post') }}</a>
            @endauth
        </div>

        @if ($posts->isNotEmpty())
            <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($posts as $post)
                    <a href="{{ route('blog.show', $post) }}" class="surface flex flex-col p-4 transition hover:border-electric-300/40">
                        <p class="text-[10px] uppercase tracking-[0.12em] text-slate-500">{{ $post->published_at->format('d M Y') }} · {{ $post->author?->name ?? __('Kuponcu') }}</p>
                        <h2 class="mt-2 text-base font-semibold text-white">{{ $post->title }}</h2>
                        <p class="mt-2 line-clamp-3 text-xs text-slate-400">{{ $post->summary() }}</p>
                    </a>
                @endforeach
            </div>
            <div class="mt-6">{{ $posts->links() }}</div>
        @else
            <x-empty-state class="mt-6" icon="file-text" title="{{ __('No posts yet') }}" description="{{ __('Published articles will be listed here.') }}" />
        @endif
    </div>
@endsection
