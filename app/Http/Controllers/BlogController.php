<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BlogController extends Controller
{
    public function index(): View
    {
        $posts = BlogPost::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9);

        return view('store.blog.index', compact('posts'));
    }

    public function show(BlogPost $blogPost): View
    {
        abort_unless($blogPost->isPublished(), 404);

        $blogPost->load('visibleComments');

        return view('store.blog.show', ['post' => $blogPost]);
    }

    public function storeComment(Request $request, BlogPost $blogPost): RedirectResponse
    {
        abort_unless($blogPost->isPublished(), 404);

        if (filled($request->input('website'))) {
            return back()->with('status', __('aldawy.blog_comment_success'));
        }

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $blogPost->comments()->create([
            'author_name' => trim(strip_tags($data['author_name'])),
            'body' => trim(strip_tags($data['body'])),
            'is_visible' => true,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', __('aldawy.blog_comment_success'));
    }
}
