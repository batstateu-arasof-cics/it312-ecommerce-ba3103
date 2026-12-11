<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest()->orderByDesc('id')->paginate(12);

        return view('catalog::admin.products.index', compact('products'));
    }

    public function create()
    {
        $product = new Product(['stock' => 0, 'is_active' => true]);
        $categories = Category::orderBy('name')->get();

        return view('catalog::admin.products.create', compact('product', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedProduct($request, true);
        $data['slug'] = $this->uniqueSlug($data['name']);
        Product::create($data);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('catalog::admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validatedProduct($request);
        if ($data['name'] !== $product->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product);
        }

        // Existing stock is owned by Inventory; only validated catalog fields are updated.
        $product->update($data);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        // Preserve product references in orders and carts by deactivating instead of deleting.
        $product->update(['is_active' => false]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deactivated successfully.');
    }

    private function validatedProduct(Request $request, bool $creating = false): array
    {
        $rules = [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'],
            'is_active' => ['required', 'boolean'],
        ];
        if ($creating) {
            $rules['stock'] = ['required', 'integer', 'min:0', 'max:2147483647'];
        }

        return $request->validate($rules);
    }

    private function uniqueSlug(string $name, ?Product $product = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::where('slug', $slug)
            ->when($product, fn ($query) => $query->where('id', '!=', $product->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
