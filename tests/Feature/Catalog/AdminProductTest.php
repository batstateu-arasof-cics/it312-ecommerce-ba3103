<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function loginAsAdmin(): void
    {
        $this->actingAs(User::where('email', 'admin@shop.test')->firstOrFail());
    }

    private function productData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Handmade Shoulder Bag',
            'category_id' => Category::where('slug', 'apparel')->firstOrFail()->id,
            'description' => 'Handwoven everyday shoulder bag.',
            'price' => '350.00', 'stock' => 10, 'is_active' => 1,
        ], $overrides);
    }

    public function test_guests_and_customers_cannot_access_product_management_routes(): void
    {
        $product = Product::firstOrFail();
        $routes = [
            ['GET', '/admin/products'], ['GET', '/admin/products/create'],
            ['POST', '/admin/products'], ['GET', '/admin/products/'.$product->id.'/edit'],
            ['PUT', '/admin/products/'.$product->id], ['DELETE', '/admin/products/'.$product->id],
        ];
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('login'));
        }
        $this->actingAs(User::where('email', 'customer@shop.test')->firstOrFail());
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->assertDatabaseCount('products', 12);
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_admin_can_open_list_create_and_prefilled_edit_pages(): void
    {
        $this->loginAsAdmin();
        $product = Product::firstOrFail();
        $this->get('/admin/products')->assertOk()->assertSee('Manage products')->assertSee($product->name);
        $this->get('/admin/products/create')->assertOk()->assertSee('Starting stock');
        $this->get('/admin/products/'.$product->id.'/edit')->assertOk()
            ->assertSee('value="'.$product->name.'"', false)
            ->assertSee('readonly', false)->assertDontSee('name="stock"', false);
    }

    public function test_admin_can_create_a_product_with_starting_stock(): void
    {
        $this->loginAsAdmin();
        $this->post('/admin/products', $this->productData())
            ->assertRedirect(route('admin.products.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('products', [
            'name' => 'Handmade Shoulder Bag', 'slug' => 'handmade-shoulder-bag',
            'price' => 350, 'stock' => 10, 'is_active' => true,
        ]);
        $this->get('/products/handmade-shoulder-bag')->assertOk();
    }

    public function test_create_and_rename_generate_unique_slugs(): void
    {
        $this->loginAsAdmin();
        for ($number = 0; $number < 2; $number++) {
            $this->post('/admin/products', $this->productData())->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('products', ['slug' => 'handmade-shoulder-bag']);
        $this->assertDatabaseHas('products', ['slug' => 'handmade-shoulder-bag-2']);
        $other = Product::firstOrFail();
        $this->put('/admin/products/'.$other->id, $this->productData())
            ->assertRedirect(route('admin.products.index'));
        $this->assertSame('handmade-shoulder-bag-3', $other->fresh()->slug);
    }

    public function test_update_changes_catalog_fields_but_preserves_stock_and_image(): void
    {
        $this->loginAsAdmin();
        $product = Product::firstOrFail();
        $stock = $product->stock;
        $this->put('/admin/products/'.$product->id, $this->productData([
            'price' => '375.00', 'stock' => 999, 'image' => 'unvalidated.jpg', 'slug' => 'unvalidated-slug',
        ]))->assertRedirect(route('admin.products.index'))->assertSessionHas('success');
        $product->refresh();
        $this->assertSame('375.00', $product->price);
        $this->assertSame($stock, $product->stock);
        $this->assertNull($product->image);
        $this->assertSame('handmade-shoulder-bag', $product->slug);
        $this->put('/admin/products/'.$product->id, $this->productData(['price' => '400.00']))
            ->assertSessionHasNoErrors();
        $this->assertSame('handmade-shoulder-bag', $product->fresh()->slug);
    }

    public function test_create_and_update_reject_invalid_catalog_fields(): void
    {
        $this->loginAsAdmin();
        $product = Product::firstOrFail();
        $invalidInputs = [
            ['name', ''], ['name', str_repeat('a', 201)], ['name', ['invalid']],
            ['category_id', 999999], ['category_id', ['invalid']],
            ['price', 0], ['price', -1], ['price', 'invalid'], ['price', '1.001'],
            ['price', '100000000'], ['description', ['invalid']], ['is_active', 'invalid'],
        ];
        foreach ($invalidInputs as [$field, $value]) {
            $data = $this->productData([$field => $value]);
            $this->post('/admin/products', $data)->assertSessionHasErrors($field);
            $this->put('/admin/products/'.$product->id, $data)->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('products', 12);
        $this->assertSame($product->name, $product->fresh()->name);
    }

    public function test_creation_rejects_invalid_starting_stock(): void
    {
        $this->loginAsAdmin();
        foreach ([-1, '1.5', 'invalid', '2147483648'] as $stock) {
            $this->post('/admin/products', $this->productData(['stock' => $stock]))
                ->assertSessionHasErrors('stock');
        }
        $this->assertDatabaseCount('products', 12);
    }

    public function test_deactivation_preserves_record_and_hides_product_from_shop_and_search(): void
    {
        $this->loginAsAdmin();
        $product = Product::firstOrFail();
        $stock = $product->stock;
        $this->delete('/admin/products/'.$product->id)
            ->assertRedirect(route('admin.products.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => $stock, 'is_active' => false]);
        $this->get('/products/'.$product->slug)->assertNotFound();
        $this->get('/products')->assertOk()->assertDontSee($product->name);
        $this->get('/search?q='.urlencode($product->name))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 0);
        $this->get('/admin/products')->assertOk()->assertSee($product->name)->assertSee('Inactive');
    }

    public function test_edit_can_reactivate_a_product(): void
    {
        $this->loginAsAdmin();
        $product = Product::firstOrFail();
        $product->update(['is_active' => false]);
        $this->put('/admin/products/'.$product->id, $this->productData(['name' => $product->name]))
            ->assertRedirect(route('admin.products.index'));
        $this->assertTrue($product->fresh()->is_active);
        $this->get('/products/'.$product->slug)->assertOk();
    }

    public function test_admin_list_paginates_and_includes_inactive_products(): void
    {
        $this->loginAsAdmin();
        $this->post('/admin/products', $this->productData(['is_active' => 0]));
        $this->get('/admin/products')->assertOk()->assertSee('Handmade Shoulder Bag')
            ->assertViewHas('products', fn ($products) => $products->total() === 13 && $products->count() === 12);
        $this->get('/admin/products?page=2')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 1);
    }

    public function test_validation_redirect_preserves_valid_input(): void
    {
        $this->loginAsAdmin();
        $this->from('/admin/products/create')->followingRedirects()
            ->post('/admin/products', $this->productData(['price' => 0]))
            ->assertOk()->assertSee('value="Handmade Shoulder Bag"', false)
            ->assertSee('The price field must be greater than 0.');
    }
}
