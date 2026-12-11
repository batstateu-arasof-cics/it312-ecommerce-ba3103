@extends('layouts.app')

@section('title', 'Manage products')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.dashboard') }}" class="text-sm underline">Back to admin dashboard</a>
        <h1 class="text-2xl font-bold mt-2">Manage products</h1>
    </div>
    <a href="{{ route('admin.products.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">Create product</a>
</div>

<p class="text-sm text-gray-600 mb-4">Deactivated products are hidden from the shop. Edit a product to reactivate it. Existing stock changes are managed through Inventory.</p>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Products with categories, prices, stock, status, and management actions</caption>
        <thead class="bg-gray-100">
            <tr>
                <th scope="col" class="px-4 py-3">Name</th>
                <th scope="col" class="px-4 py-3">Category</th>
                <th scope="col" class="px-4 py-3">Price</th>
                <th scope="col" class="px-4 py-3">Stock</th>
                <th scope="col" class="px-4 py-3">Status</th>
                <th scope="col" class="px-4 py-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr class="border-t">
                    <th scope="row" class="px-4 py-3 font-medium">{{ $product->name }}</th>
                    <td class="px-4 py-3">{{ $product->category->name }}</td>
                    <td class="px-4 py-3">₱{{ number_format($product->price, 2) }}</td>
                    <td class="px-4 py-3">{{ $product->stock }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-block rounded px-2 py-1 {{ $product->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $product->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ route('admin.products.edit', $product) }}"
                               aria-label="Edit {{ $product->name }}" class="underline">Edit</a>
                            @if ($product->is_active)
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                      onsubmit="return confirm('Deactivate this product? It will be hidden from the shop.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Deactivate {{ $product->name }}"
                                            class="text-red-700 underline">Deactivate</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-gray-500">No products yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection
