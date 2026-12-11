<?php

namespace App\Modules\Search\Http\Controllers;

use App\Contracts\SearchServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Search\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SearchServiceInterface $search)
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:99999999.99'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:99999999.99'],
        ];
        if ($request->filled('min_price')) {
            $rules['max_price'][] = 'gte:min_price';
        }

        $validated = $request->validate($rules, [
            'max_price.gte' => 'The maximum price must be at least the minimum price.',
        ]);
        $query = trim($validated['q'] ?? '');
        $filters = [
            'category_id' => $validated['category_id'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
        ];

        $products = $search->search($query, $filters);
        $categories = Category::orderBy('name')->get();

        return view('search::index', compact('products', 'query', 'categories', 'filters'));
    }

    public function suggestions(Request $request, SearchService $search)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = trim($validated['q'] ?? '');

        return response()->json([
            'suggestions' => $search->suggestions($query),
        ]);
    }
}
