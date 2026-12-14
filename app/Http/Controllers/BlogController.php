<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $posts = Post::published()
            ->with('category', 'author')
            ->when($request->query('category'), fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->query('q'), fn ($q, $search) => $q->where('title', 'like', "%{$search}%"))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('pages.blog.index', [
            'posts' => $posts,
            'categories' => PostCategory::withCount('posts')->when(repair_only(), fn ($q) => $q->where('slug', 'repair-guides'))->get(),
            'featured' => Post::published()->with('category')->latest('published_at')->first(),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless(Post::published()->whereKey($post->id)->exists(), 404);

        $post->increment('views');

        return view('pages.blog.show', [
            'post' => $post->load('category', 'author'),
            'related' => Post::published()->with('category')->where('id', '!=', $post->id)
                ->when($post->post_category_id, fn ($q) => $q->where('post_category_id', $post->post_category_id))
                ->latest('published_at')->take(3)->get(),
        ]);
    }
}
