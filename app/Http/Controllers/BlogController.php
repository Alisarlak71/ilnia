<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(?BlogCategory $category = null): View
    {
        $categories = BlogCategory::whereHas('posts', fn ($query) => $query->published())
            ->orderBy('name')
            ->get();

        $posts = BlogPost::published()
            ->when($category, fn ($query) => $query->whereBelongsTo($category, 'category'))
            ->with('category')
            ->latest('published_at')
            ->latest('id')
            ->paginate(12);

        abort_if($category && $posts->total() === 0, 404);

        return view('blog.index', compact('categories', 'category', 'posts'));
    }

    public function show(string $slug): View
    {
        $post = BlogPost::published()->with('category')->where('slug', $slug)->firstOrFail();

        return view('blog.show', ['post' => $post]);
    }
}
