<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogPostRequest;
use App\Models\BlogPost;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('admin.posts.index', [
            'posts' => BlogPost::query()->with('author:id,name')->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.posts.form', ['post' => new BlogPost]);
    }

    public function store(BlogPostRequest $request, AuditService $audit): RedirectResponse
    {
        $post = BlogPost::create($request->postAttributes() + ['user_id' => $request->user()->id]);

        $audit->record('blog.created', $post, null, $audit->snapshot($post), $request);

        return redirect()->route('admin.posts.index')->with('success', 'Post saved.');
    }

    public function edit(BlogPost $post): View
    {
        return view('admin.posts.form', ['post' => $post]);
    }

    public function update(BlogPostRequest $request, BlogPost $post, AuditService $audit): RedirectResponse
    {
        $before = $audit->snapshot($post);
        $post->update($request->postAttributes($post));
        $audit->record('blog.updated', $post, $before, $audit->snapshot($post), $request);

        return redirect()->route('admin.posts.index')->with('success', 'Post updated.');
    }

    public function destroy(Request $request, BlogPost $post, AuditService $audit): RedirectResponse
    {
        $before = $audit->snapshot($post);
        $audit->record('blog.deleted', $post, $before, null, $request);
        $post->delete();

        return back()->with('success', 'Post deleted.');
    }
}
