@extends('layouts.app')

@section('title', 'Search')

@section('content')
@php
    $formValue = function ($field, $default = '') {
        $value = old($field, $default);
        return is_scalar($value) ? $value : '';
    };
@endphp
<form method="GET" action="{{ route('search.index') }}" class="flex flex-wrap items-end gap-3 mb-6">
    <div class="flex-1 min-w-48">
        <label for="search-query" class="block text-sm font-medium mb-1">Search products</label>
        <input id="search-query" name="q" value="{{ $formValue('q', $query) }}"
               placeholder="Search products" maxlength="255"
               list="product-suggestions" autocomplete="off" aria-describedby="suggestions-status"
               class="w-full border rounded px-3 py-2">
        @error('q') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
        <datalist id="product-suggestions"></datalist>
        <p id="suggestions-status" role="status" aria-live="polite" class="text-sm text-gray-600 mt-1">Type at least 2 characters for product suggestions.</p>
    </div>
    <div>
        <label for="category_id" class="block text-sm font-medium mb-1">Category</label>
        <select id="category_id" name="category_id" aria-describedby="category-error"
                @error('category_id') aria-invalid="true" @enderror
                class="w-full border rounded px-3 py-2">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                    @selected((string) $formValue('category_id', $filters['category_id'] ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <p id="category-error" class="text-sm text-red-700 mt-1">@error('category_id') {{ $message }} @enderror</p>
    </div>
    <div>
        <label for="min_price" class="block text-sm font-medium mb-1">Minimum price (PHP)</label>
        <input id="min_price" name="min_price" type="number" min="0" max="99999999.99" step="0.01"
               value="{{ $formValue('min_price', $filters['min_price'] ?? '') }}"
               placeholder="No minimum" aria-describedby="min-price-error"
               @error('min_price') aria-invalid="true" @enderror
               class="w-full sm:w-40 border rounded px-3 py-2">
        <p id="min-price-error" class="text-sm text-red-700 mt-1">@error('min_price') {{ $message }} @enderror</p>
    </div>
    <div>
        <label for="max_price" class="block text-sm font-medium mb-1">Maximum price (PHP)</label>
        <input id="max_price" name="max_price" type="number" min="0" max="99999999.99" step="0.01"
               value="{{ $formValue('max_price', $filters['max_price'] ?? '') }}"
               placeholder="No maximum" aria-describedby="max-price-error"
               @error('max_price') aria-invalid="true" @enderror
               class="w-full sm:w-40 border rounded px-3 py-2">
        <p id="max-price-error" class="text-sm text-red-700 mt-1">@error('max_price') {{ $message }} @enderror</p>
    </div>
    {{-- TODO (Search team): rating and sort inputs --}}
    <button class="bg-gray-900 text-white rounded px-4 py-2">Search</button>
</form>

<p class="text-sm text-gray-500 mb-4">{{ $products->total() }} result(s){{ $query !== '' ? ' for "'.$query.'"' : '' }}</p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @foreach ($products as $product)
        <a href="{{ route('catalog.show', $product) }}" class="bg-white rounded shadow hover:shadow-md block p-3">
            <p class="text-xs text-gray-500">{{ $product->category->name }}</p>
            <p class="font-medium">{{ $product->name }}</p>
            <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
        </a>
    @endforeach
</div>
<div class="mt-6">{{ $products->links() }}</div>
<script>
(() => {
    const input = document.getElementById('search-query');
    const list = document.getElementById('product-suggestions');
    const status = document.getElementById('suggestions-status');
    const endpoint = @json(route('search.suggestions'));
    let timer;
    let pending;
    let version = 0;

    function updateSuggestions() {
        clearTimeout(timer);
        if (pending) pending.abort();
        const currentVersion = ++version;
        const query = input.value.trim();
        list.replaceChildren();

        if ([...query].length < 2) {
            status.textContent = 'Type at least 2 characters for product suggestions.';
            return;
        }
        status.textContent = 'Looking for suggestions…';

        timer = setTimeout(async () => {
            const controller = new AbortController();
            pending = controller;
            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', query);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Suggestions unavailable');
                const data = await response.json();
                if (currentVersion !== version) return;

                const names = Array.isArray(data.suggestions)
                    ? data.suggestions.filter(name => typeof name === 'string').slice(0, 8)
                    : [];
                const options = names.map(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    return option;
                });
                list.replaceChildren(...options);
                status.textContent = names.length
                    ? 'Choose a suggested name, then press Search.'
                    : 'No product suggestions. You can still press Search.';
            } catch (error) {
                if (error.name !== 'AbortError' && currentVersion === version) {
                    status.textContent = 'Suggestions unavailable. You can still press Search.';
                }
            } finally {
                if (pending === controller) pending = null;
            }
        }, 250);
    }

    input.addEventListener('input', event => {
        if (!event.isComposing) updateSuggestions();
    });
    input.addEventListener('compositionstart', () => {
        clearTimeout(timer);
        if (pending) pending.abort();
        ++version;
        list.replaceChildren();
    });
    input.addEventListener('compositionend', updateSuggestions);
})();
</script>
@endsection
