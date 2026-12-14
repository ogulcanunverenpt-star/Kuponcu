@extends('layouts.dashboard')

@section('title', __('My posts'))

@section('dashboard')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="font-display text-[21px] font-bold text-white">{{ __('My posts') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Write articles for the Kuponcu blog. Published posts appear on the blog page right away.') }}</p>
        </div>
        <a href="{{ route('dashboard.posts.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-3.5 w-3.5"></i> {{ __('New post') }}</a>
    </div>

    @if ($posts->isNotEmpty())
        <div class="table-shell mt-5 overflow-x-auto">
            <table class="w-full min-w-[520px] text-left text-xs">
                <thead class="border-b border-[#e8ece7] text-[9px] uppercase tracking-[0.1em] text-slate-500">
                    <tr><th class="px-5 py-3">{{ __('Title') }}</th><th class="px-3 py-3">{{ __('Status') }}</th><th class="px-5 py-3 text-right">{{ __('Actions') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @foreach ($posts as $post)
                        <tr>
                            <td class="px-5 py-3">
                                @if ($post->isPublished())
                                    <a href="{{ route('blog.show', $post) }}" class="font-semibold text-slate-200 hover:text-electric-200">{{ $post->title }}</a>
                                @else
                                    <span class="font-semibold text-slate-200">{{ $post->title }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-500">{{ $post->status === 'published' ? __('Published') : __('Draft') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('dashboard.posts.edit', $post) }}" class="icon-btn h-8 w-8"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></a>
                                    <form method="POST" action="{{ route('dashboard.posts.destroy', $post) }}" onsubmit="return confirm('{{ __('Delete this post?') }}')">
                                        @csrf @method('DELETE')
                                        <button class="icon-btn h-8 w-8 hover:text-rose-300"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $posts->links() }}</div>
    @else
        <x-empty-state class="mt-5" icon="file-text" title="{{ __('No posts yet') }}" description="{{ __('Your articles will show up here.') }}" action-label="{{ __('Write a post') }}" :action-url="route('dashboard.posts.create')" />
    @endif
@endsection
