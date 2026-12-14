@extends('layouts.admin')
@section('title', 'Blog posts')
@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="font-display text-xl font-bold text-slate-100">Blog posts</h2>
            <p class="mt-1 text-xs text-slate-500">Write and publish articles. Drafts stay hidden from the public blog.</p>
        </div>
        <a href="{{ route('admin.posts.create') }}" class="btn-primary btn-sm">New post</a>
    </div>

    <div class="table-shell mt-4 overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-xs">
            <thead class="border-b border-[#e8ece7] text-[9px] uppercase tracking-[0.1em] text-slate-500">
                <tr><th class="px-5 py-3">Post</th><th class="px-3 py-3">Author</th><th class="px-3 py-3">Status</th><th class="px-5 py-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($posts as $post)
                    <tr>
                        <td class="px-5 py-3 font-semibold text-slate-200">{{ $post->title }}</td>
                        <td class="px-3 py-3 text-slate-500">{{ $post->author?->name ?? 'Deleted user' }}</td>
                        <td class="px-3 py-3">
                            <span class="rounded-full px-2 py-0.5 text-[8px] font-bold uppercase tracking-[0.06em] {{ $post->isPublished() ? 'bg-[#eef3eb] text-[#1d7047]' : 'bg-white/5 text-slate-500' }}">{{ $post->isPublished() ? 'Published' : ($post->status === 'published' ? 'Scheduled' : 'Draft') }}</span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-1.5">
                                @if ($post->isPublished())
                                    <a href="{{ route('blog.show', $post) }}" class="icon-btn h-8 w-8" title="View"><i data-lucide="external-link" class="h-3.5 w-3.5"></i></a>
                                @endif
                                <a href="{{ route('admin.posts.edit', $post) }}" class="icon-btn h-8 w-8"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></a>
                                <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn h-8 w-8 hover:text-rose-300"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">No posts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
