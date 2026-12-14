<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlogPostRequest;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberPostController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.posts.index', [
            'posts' => BlogPost::query()->where('user_id', $request->user()->id)->latest()->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.posts.form', ['post' => new BlogPost]);
    }

    public function store(BlogPostRequest $request): RedirectResponse
    {
        $post = BlogPost::create($request->postAttributes() + ['user_id' => $request->user()->id]);

        return redirect()->route('dashboard.posts.index')->with('success', __('Post saved.'));
    }

    public function edit(Request $request, BlogPost $post): View
    {
        $this->ensureOwner($request, $post);

        return view('dashboard.posts.form', ['post' => $post]);
    }

    public function update(BlogPostRequest $request, BlogPost $post): RedirectResponse
    {
        $this->ensureOwner($request, $post);
        $post->update($request->postAttributes($post));

        return redirect()->route('dashboard.posts.index')->with('success', __('Post updated.'));
    }

    public function destroy(Request $request, BlogPost $post): RedirectResponse
    {
        $this->ensureOwner($request, $post);
        $post->delete();

        return redirect()->route('dashboard.posts.index')->with('success', __('Post deleted.'));
    }

    private function ensureOwner(Request $request, BlogPost $post): void
    {
        abort_unless($post->user_id === $request->user()->id, 403);
    }
}
