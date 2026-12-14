<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\BlogReaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return view('blog.index', [
            'posts' => BlogPost::query()->published()->with('author:id,name')->latest('published_at')->paginate(9),
        ]);
    }

    public function show(Request $request, BlogPost $post): View
    {
        $canSeeDraft = $request->user()?->isAdmin() || $request->user()?->id === $post->user_id;

        abort_unless($post->isPublished() || $canSeeDraft, 404);

        $post->load(['author:id,name', 'comments.user:id,name']);

        return view('blog.show', [
            'post' => $post,
            'likes' => $post->reactions()->where('type', BlogReaction::LIKE)->count(),
            'dislikes' => $post->reactions()->where('type', BlogReaction::DISLIKE)->count(),
            'userReaction' => $request->user()
                ? $post->reactions()->where('user_id', $request->user()->id)->value('type')
                : null,
        ]);
    }

    public function storeComment(Request $request, BlogPost $post): RedirectResponse
    {
        abort_unless($post->isPublished(), 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $post->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->to(route('blog.show', $post).'#comments')->with('success', __('Comment posted.'));
    }

    /**
     * Pressing the same reaction again removes it; pressing the other one switches to it.
     */
    public function react(Request $request, BlogPost $post, string $type): RedirectResponse
    {
        abort_unless($post->isPublished(), 404);
        abort_unless(in_array($type, [BlogReaction::LIKE, BlogReaction::DISLIKE], true), 404);

        $existing = BlogReaction::query()
            ->where('blog_post_id', $post->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existing?->type === $type) {
            $existing->delete();
        } elseif ($existing) {
            $existing->update(['type' => $type]);
        } else {
            BlogReaction::create([
                'blog_post_id' => $post->id,
                'user_id' => $request->user()->id,
                'type' => $type,
            ]);
        }

        return redirect()->route('blog.show', $post);
    }
}
