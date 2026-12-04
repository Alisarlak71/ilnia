<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::active()
            ->with(['variants', 'images'])
            ->latest('id')
            ->take(8)
            ->get();

        // Category shortcuts: only categories that have at least one active product.
        $categories = Category::query()
            ->whereHas('products', fn ($query) => $query->active())
            ->withCount(['products' => fn ($query) => $query->active()])
            ->ordered()
            ->get();

        return view('home', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }
}
