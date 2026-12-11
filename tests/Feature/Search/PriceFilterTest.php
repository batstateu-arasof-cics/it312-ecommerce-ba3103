<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceFilterTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private int $productNumber = 0;

    protected function setUp(): void
    {
        parent::setUp();
        // Other suites may initialize the shared test database with seeded products.
        Product::query()->delete();
        $this->category = Category::create(['name' => 'Bags', 'slug' => 'bags']);
    }

    private function product(string $name, string $price, array $overrides = []): Product
    {
        return Product::create(array_replace([
            'category_id' => $this->category->id,
            'name' => $name,
            'slug' => 'price-test-'.++$this->productNumber,
            'description' => 'Handmade item',
            'price' => $price,
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function url(array $filters = []): string
    {
        return '/search?'.http_build_query($filters);
    }

    public function test_range_includes_both_boundaries_and_excludes_outside_prices(): void
    {
        $low = $this->product('Lower boundary bag', '200.00');
        $high = $this->product('Upper boundary bag', '400.00');
        $this->product('Too cheap', '199.99');
        $this->product('Too expensive', '400.01');

        $this->get($this->url(['min_price' => 200, 'max_price' => 400]))->assertOk()
            ->assertViewHas('products', fn ($products) =>
                $products->total() === 2
                && $products->pluck('id')->sort()->values()->all() === [$low->id, $high->id]
            )
            ->assertSee($low->name)->assertSee($high->name)
            ->assertDontSee('Too cheap')->assertDontSee('Too expensive');
    }

    public function test_minimum_and_maximum_can_be_used_separately(): void
    {
        $this->product('Cheap bag', '100.00');
        $this->product('Midrange bag', '250.00');
        $this->product('Premium bag', '500.00');

        $this->get($this->url(['min_price' => 250]))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 2)
            ->assertSee('Midrange bag')->assertSee('Premium bag')->assertDontSee('Cheap bag');
        $this->get($this->url(['max_price' => 250]))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 2)
            ->assertSee('Cheap bag')->assertSee('Midrange bag')->assertDontSee('Premium bag');
    }

    public function test_blank_bounds_keep_all_active_products(): void
    {
        $this->product('Active bag', '100.00');
        $this->product('Hidden bag', '100.00', ['is_active' => false]);

        foreach ([[], ['min_price' => '', 'max_price' => '']] as $filters) {
            $this->get($this->url($filters))->assertOk()
                ->assertViewHas('products', fn ($products) => $products->total() === 1)
                ->assertSee('Active bag')->assertDontSee('Hidden bag');
        }
    }

    public function test_zero_decimal_and_equal_bounds_are_supported(): void
    {
        $this->product('Free sample', '0.00');
        $this->product('Exact decimal bag', '250.50');
        $this->product('Other decimal bag', '250.51');

        $this->get($this->url(['min_price' => '0', 'max_price' => '0']))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 1)
            ->assertSee('Free sample')->assertDontSee('Exact decimal bag');
        $this->get($this->url(['min_price' => '250.50', 'max_price' => '250.50']))->assertOk()
            ->assertSee('Exact decimal bag')->assertDontSee('Other decimal bag');
    }

    public function test_keyword_name_and_description_matches_both_obey_price_bounds(): void
    {
        $this->product('Woven shoulder bag', '220.00');
        $this->product('Handmade pouch', '280.00', ['description' => 'Woven design']);
        $this->product('Woven luxury bag', '600.00');
        $this->product('Expensive pouch', '700.00', ['description' => 'Woven design']);
        $this->product('Unrelated bag', '250.00');
        $this->product('Woven hidden bag', '250.00', ['is_active' => false]);

        $this->get($this->url(['q' => 'woven', 'min_price' => 200, 'max_price' => 300]))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 2)
            ->assertSee('Woven shoulder bag')->assertSee('Handmade pouch')
            ->assertDontSee('Woven luxury bag')->assertDontSee('Expensive pouch')
            ->assertDontSee('Unrelated bag')->assertDontSee('Woven hidden bag');
    }

    public function test_invalid_prices_and_keyword_types_return_validation_errors(): void
    {
        foreach (['min_price', 'max_price'] as $field) {
            foreach (['abc', '-1', '1.234', '100000000', ['200']] as $value) {
                $this->getJson($this->url([$field => $value]))
                    ->assertUnprocessable()->assertJsonValidationErrors($field);
            }
        }
        $this->getJson($this->url(['q' => ['bag']]))->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson($this->url(['q' => str_repeat('a', 256)]))
            ->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_reversed_range_redirects_with_errors_and_retains_submitted_values(): void
    {
        $this->from('/search')->get($this->url([
            'q' => 'bag', 'min_price' => '500', 'max_price' => '400',
        ]))->assertRedirect('/search')->assertSessionHasErrors('max_price')
            ->assertSessionHasInput('q', 'bag')
            ->assertSessionHasInput('min_price', '500')
            ->assertSessionHasInput('max_price', '400');
    }

    public function test_valid_filter_values_are_rendered_back_into_the_form(): void
    {
        $this->get($this->url(['q' => 'bag', 'min_price' => '200.25', 'max_price' => '400.50']))->assertOk()
            ->assertViewHas('query', 'bag')
            ->assertSee('value="bag"', false)
            ->assertSee('value="200.25"', false)
            ->assertSee('value="400.50"', false)
            ->assertSee('name="min_price"', false)
            ->assertSee('name="max_price"', false);
    }

    public function test_pagination_preserves_keyword_and_bounds_and_filters_second_page(): void
    {
        for ($index = 0; $index < 13; $index++) {
            $this->product('Travel bag '.$index, '250.00');
        }
        $this->product('Travel bag outside range', '500.00');
        $response = $this->get($this->url(['q' => 'Travel bag', 'min_price' => 200, 'max_price' => 300]));
        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(13, $products->total());
        $this->assertCount(12, $products->items());
        $next = $products->nextPageUrl();
        parse_str(parse_url($next, PHP_URL_QUERY), $parameters);
        $this->assertSame('Travel bag', $parameters['q']);
        $this->assertSame('200', $parameters['min_price']);
        $this->assertSame('300', $parameters['max_price']);
        $this->assertSame('2', $parameters['page']);
        $this->get($next)->assertOk()
            ->assertViewHas('products', fn ($page) =>
                $page->currentPage() === 2 && count($page->items()) === 1
                && (float) $page->first()->price === 250.0
            )
            ->assertDontSee('Travel bag outside range');
    }

    public function test_empty_range_and_inactive_matches_return_zero_results(): void
    {
        $this->product('Hidden matching bag', '250.00', ['is_active' => false]);
        $this->product('Active outside range', '500.00');

        $this->get($this->url(['min_price' => 200, 'max_price' => 300]))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 0)
            ->assertSee('0 result(s)')
            ->assertDontSee('Hidden matching bag')->assertDontSee('Active outside range');
    }
}
