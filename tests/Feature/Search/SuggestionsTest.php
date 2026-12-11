<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuggestionsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private int $productNumber = 0;

    private function product(string $name, array $overrides = []): Product
    {
        return Product::create(array_replace([
            'category_id' => Category::firstOrFail()->id,
            'name' => $name,
            'slug' => 'suggestion-fixture-'.++$this->productNumber,
            'description' => 'Suggestion fixture',
            'price' => '350.00',
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function endpoint(string $query): string
    {
        return '/search/suggestions?'.http_build_query(['q' => $query]);
    }

    public function test_guests_receive_matching_active_product_names_only(): void
    {
        $this->product('Woven Travel Bag');
        $this->product('Woven Hidden Bag', ['is_active' => false]);
        $this->product('Unrelated Product', ['description' => 'Woven in the description only']);

        $this->getJson($this->endpoint('Woven'))->assertOk()
            ->assertExactJson(['suggestions' => ['Woven Travel Bag']]);
    }

    public function test_matching_ignores_case_and_trims_surrounding_spaces(): void
    {
        $this->product('Handwoven Pouch');
        $this->getJson($this->endpoint('  WOVEN  '))->assertOk()
            ->assertExactJson(['suggestions' => ['Handwoven Pouch']]);
    }

    public function test_missing_blank_and_single_character_queries_return_no_suggestions(): void
    {
        foreach (['/search/suggestions', $this->endpoint(''), $this->endpoint('   '), $this->endpoint('b')] as $url) {
            $this->getJson($url)->assertOk()->assertExactJson(['suggestions' => []]);
        }
        $this->getJson($this->endpoint('ba'))->assertOk()
            ->assertJsonFragment(['Bayong Tote Bag']);
    }

    public function test_results_are_unique_alphabetical_and_limited_to_eight_names(): void
    {
        for ($number = 10; $number >= 1; $number--) {
            $this->product(sprintf('Suggestion Bag %02d', $number));
        }
        $this->product('Suggestion Bag 01');
        $expected = [];
        for ($number = 1; $number <= 8; $number++) {
            $expected[] = sprintf('Suggestion Bag %02d', $number);
        }

        $this->getJson($this->endpoint('Suggestion Bag'))->assertOk()
            ->assertExactJson(['suggestions' => $expected]);
    }

    public function test_array_and_overlong_queries_return_validation_errors(): void
    {
        $this->getJson('/search/suggestions?q[]=bag')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson($this->endpoint(str_repeat('a', 101)))
            ->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson($this->endpoint(str_repeat('a', 100)))->assertOk()
            ->assertExactJson(['suggestions' => []]);
    }

    public function test_sql_wildcards_and_escape_characters_are_treated_as_literal_text(): void
    {
        $this->product('Discount 50% Bag');
        $this->product('Discount 500 Bag');
        $this->product('Code A_B Bag');
        $this->product('Code AXB Bag');
        $this->product('Wow!! Bag');

        foreach ([
            '50%' => 'Discount 50% Bag',
            'A_B' => 'Code A_B Bag',
            '!!' => 'Wow!! Bag',
        ] as $query => $expected) {
            $this->getJson($this->endpoint($query))->assertOk()
                ->assertExactJson(['suggestions' => [$expected]]);
        }
        $this->getJson($this->endpoint("' OR 1=1 --"))->assertOk()
            ->assertExactJson(['suggestions' => []]);
    }

    public function test_no_match_returns_an_empty_list(): void
    {
        $this->getJson($this->endpoint('NoMatchingProductXYZ'))->assertOk()
            ->assertExactJson(['suggestions' => []]);
    }

    public function test_search_page_contains_labelled_suggestions_input_and_normal_get_form(): void
    {
        $this->get('/search')->assertOk()
            ->assertSee('method="GET"', false)
            ->assertSee('action="'.route('search.index').'"', false)
            ->assertSee('for="search-query"', false)
            ->assertSee('list="product-suggestions"', false)
            ->assertSee('id="product-suggestions"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee(json_encode(route('search.suggestions')), false)
            ->assertSee("input.addEventListener('input'", false);
    }

    public function test_selected_suggestion_can_be_submitted_to_normal_search(): void
    {
        $name = 'Bayong Tote Bag';
        $this->getJson($this->endpoint('bayong'))->assertOk()
            ->assertExactJson(['suggestions' => [$name]]);

        $this->get('/search?'.http_build_query(['q' => $name]))->assertOk()
            ->assertViewHas('query', $name)
            ->assertViewHas('products', fn ($products) =>
                $products->total() === 1 && $products->first()->name === $name
            )
            ->assertSee('value="'.$name.'"', false)
            ->assertSee(route('catalog.show', Product::where('name', $name)->firstOrFail()), false);
    }
}
