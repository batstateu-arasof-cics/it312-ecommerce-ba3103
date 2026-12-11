@extends('layouts.app')

@section('title', 'Create product')

@section('content')
@php
    $formValue = function ($field, $default = '') {
        $value = old($field, $default);
        return is_scalar($value) ? $value : '';
    };
@endphp
<div class="max-w-2xl">
    <a href="{{ route('admin.products.index') }}" class="text-sm underline">Back to products</a>
    <h1 class="text-2xl font-bold mt-2 mb-6">Create product</h1>

    <form method="POST" action="{{ route('admin.products.store') }}" class="bg-white rounded shadow p-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="block font-medium mb-1">Product name</label>
            <input id="name" name="name" type="text" required maxlength="200"
                   value="{{ $formValue('name') }}" aria-describedby="name-help"
                   class="w-full border rounded px-3 py-2">
            <p id="name-help" class="text-sm text-gray-600 mt-1">A unique URL slug is generated from the name.</p>
            @error('name') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="category_id" class="block font-medium mb-1">Category</label>
            <select id="category_id" name="category_id" required class="w-full border rounded px-3 py-2">
                <option value="">Select a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $formValue('category_id') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @if ($categories->isEmpty())
                <p class="text-sm text-gray-600 mt-1">A category must exist before you can create a product.</p>
            @endif
            @error('category_id') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="block font-medium mb-1">Description (optional)</label>
            <textarea id="description" name="description" rows="4" maxlength="10000"
                      class="w-full border rounded px-3 py-2">{{ $formValue('description') }}</textarea>
            @error('description') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="price" class="block font-medium mb-1">Price (PHP)</label>
                <input id="price" name="price" type="number" required min="0.01" max="99999999.99" step="0.01"
                       value="{{ $formValue('price') }}" class="w-full border rounded px-3 py-2">
                @error('price') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="stock" class="block font-medium mb-1">Starting stock</label>
                <input id="stock" name="stock" type="number" required min="0" max="2147483647" step="1"
                       value="{{ $formValue('stock', 0) }}" aria-describedby="stock-help"
                       class="w-full border rounded px-3 py-2">
                <p id="stock-help" class="text-sm text-gray-600 mt-1">Set the initial quantity here. Later stock changes are managed through Inventory.</p>
                @error('stock') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <input type="hidden" name="is_active" value="0">
            <label for="is_active" class="flex items-center gap-2">
                <input id="is_active" name="is_active" type="checkbox" value="1"
                       @checked(in_array(old('is_active', true), [true, 1, '1'], true))>
                <span>Active (visible in the shop)</span>
            </label>
            @error('is_active') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" @disabled($categories->isEmpty())
                    class="bg-gray-900 text-white rounded px-4 py-2 disabled:opacity-50">Create product</button>
            <a href="{{ route('admin.products.index') }}" class="underline">Cancel</a>
        </div>
    </form>
</div>
@endsection
