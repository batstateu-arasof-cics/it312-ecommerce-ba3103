<?php

namespace App\Modules\Search\Services;

use App\Contracts\SearchServiceInterface;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchService implements SearchServiceInterface
{
    public function search(string $query, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $products = Product::active()->with('category');

        if ($query !== '') {
            $products->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });
        }

        if (!empty($filters['category_id'])) {
            $products->where('category_id', $filters['category_id']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $products->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $products->where('price', '<=', $filters['max_price']);
        }
        // TODO (Search team): min_rating filter (use ReviewServiceInterface or join reviews once Reviews team merges)
        // TODO (Search team): sort = price_asc | price_desc | newest

        return $products->latest()->paginate($perPage)->withQueryString();
    }

    public function suggestions(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2 || mb_strlen($query) > 100) {
            return [];
        }

        // Treat SQL wildcard characters as literal search text.
        $pattern = '%'.mb_strtolower(str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $query
        )).'%';

        return Product::active()
            ->select('name')
            ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
            ->distinct()
            ->orderBy('name')
            ->limit(8)
            ->pluck('name')
            ->all();
    }
}
