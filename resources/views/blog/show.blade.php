@extends('layouts.app')

@section('title', $post->title.' — Kuponcu')

@section('content')
    <article class="mx-auto max-w-3xl px-4 py-8">
        <a href="{{ route('blog.index') }}" class="text-xs text-slate-500 hover:text-electric-200">&larr; {{ __('Back to blog') }}</a>

        <header class="mt-4">
            <p class="text-[10px] uppercase tracking-[0.12em] text-slate-500">{{ $post->published_at?->format('d M Y') ?? __('Draft') }} · {{ $post->author?->name ?? __('Kuponcu') }}</p>
            <h1 class="mt-2 font-display text-3xl font-bold text-white">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="mt-2 text-sm text-slate-400">{{ $post->excerpt }}</p>
            @endif
        </header>

        @if (! $post->isPublished())
            <div class="mt-4 rounded-lg border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-xs text-amber-200">{{ __('This post is a draft and is only visible to you.') }}</div>
        @endif

        <div class="mt-6 max-w-none text-sm leading-7 text-slate-200 [&_a]:text-[#e4c98f] [&_a]:underline [&_h2]:mb-2 [&_h2]:mt-6 [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-white [&_h3]:mb-2 [&_h3]:mt-5 [&_h3]:font-bold [&_h3]:text-white [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-4 [&_strong]:text-white [&_ul]:list-disc">
            {!! $post->renderedBody() !!}
        </div>

        <div class="mt-8 flex items-center gap-2 border-t border-white/[0.06] pt-4">
            @auth
                <form method="POST" action="{{ route('blog.reactions.store', [$post, 'like']) }}">
                    @csrf
                    <button class="btn-secondary btn-sm {{ $userReaction === 'like' ? 'border-electric-300/60 text-electric-200' : '' }}"><i data-lucide="thumbs-up" class="h-3.5 w-3.5"></i> {{ $likes }}</button>
                </form>
                <form method="POST" action="{{ route('blog.reactions.store', [$post, 'dislike']) }}">
                    @csrf
                    <button class="btn-secondary btn-sm {{ $userReaction === 'dislike' ? 'border-rose-400/60 text-rose-300' : '' }}"><i data-lucide="thumbs-down" class="h-3.5 w-3.5"></i> {{ $dislikes }}</button>
                </form>
            @else
                <span class="inline-flex items-center gap-1.5 text-xs text-slate-500"><i data-lucide="thumbs-up" class="h-3.5 w-3.5"></i> {{ $likes }} · <i data-lucide="thumbs-down" class="h-3.5 w-3.5"></i> {{ $dislikes }}</span>
                <a href="{{ route('login') }}" class="text-xs text-electric-200 hover:underline">{{ __('Sign in to react') }}</a>
            @endauth
        </div>

        <section id="comments" class="mt-8">
            <h2 class="font-display text-lg font-bold text-white">{{ __('Comments') }} ({{ $post->comments->count() }})</h2>

            @auth
                <form method="POST" action="{{ route('blog.comments.store', $post) }}" class="mt-3 grid gap-2">
                    @csrf
                    <textarea name="body" rows="3" required maxlength="1000" class="input" placeholder="{{ __('Share your thoughts') }}">{{ old('body') }}</textarea>
                    @error('body')<p class="text-xs text-rose-400">{{ $message }}</p>@enderror
                    <div class="flex justify-end"><button class="btn-primary btn-sm">{{ __('Post comment') }}</button></div>
                </form>
            @else
                <p class="mt-3 text-xs text-slate-500"><a href="{{ route('login') }}" class="text-electric-200 hover:underline">{{ __('Sign in') }}</a> {{ __('to join the discussion.') }}</p>
            @endauth

            <div class="mt-5 grid gap-3">
                @forelse ($post->comments as $comment)
                    <div class="surface p-3">
                        <p class="text-xs font-semibold text-slate-200">{{ $comment->user?->name ?? __('Deleted user') }} <span class="font-normal text-slate-500">· {{ $comment->created_at->diffForHumans() }}</span></p>
                        <p class="mt-1 whitespace-pre-line text-xs text-slate-300">{{ $comment->body }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">{{ __('No comments yet. Be the first to comment.') }}</p>
                @endforelse
            </div>
        </section>
    </article>
@endsection
