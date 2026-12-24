<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ChildCategory;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\TaxonomyService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class TaxonomyManagementTest extends TestCase
{
    private array $images = [];
    private string $imageRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->imageRoot = sys_get_temp_dir() . '/royal-taxonomy-test-' . bin2hex(random_bytes(8));
        $this->app->bind(TaxonomyService::class, fn () => new TaxonomyService($this->imageRoot));
        foreach ([
            '2026_08_25_105829_create_permissions_table.php',
            '2026_08_25_105829_create_role_table.php',
            '2026_08_25_105829_create_category_product_table.php',
            '2026_08_25_105829_create_product_subcategory_table.php',
            '2026_08_25_105829_create_category_sections_table.php',
            '2026_08_25_105829_create_offer_discount_categories_table.php',
            '2026_08_26_110000_create_child_categories_table.php',
            '2026_08_26_110200_create_product_child_category_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $this->actingAs(User::forceCreate([
            'name' => 'Taxonomy Test', 'email' => 'taxonomy@example.test', 'phone' => '01700000005',
            'password' => 'test-password', 'is_admin' => 1, 'user_role' => '1', 'status' => 1,
        ]));
    }

    protected function tearDown(): void
    {
        foreach ($this->images as $path) {
            File::delete($this->imageRoot . '/' . $path);
        }
        parent::tearDown();
    }

    private function category(string $slug = 'science'): Category
    {
        return Category::forceCreate([
            'name' => $slug, 'slug' => $slug, 'type' => 'book', 'icon' => 'legacy-placeholder.png', 'status' => 1,
        ]);
    }

    private function subcategory(Category $category, string $slug = 'physics'): Subcategory
    {
        return Subcategory::create([
            'name' => $slug, 'slug' => $slug, 'category_id' => $category->id,
            'icon' => 'legacy-placeholder.png', 'status' => 1,
        ]);
    }

    private function child(Category $category, Subcategory $subcategory): ChildCategory
    {
        return ChildCategory::create([
            'name' => 'Mechanics', 'slug' => 'mechanics', 'category_id' => $category->id,
            'subcategory_id' => $subcategory->id, 'icon' => 'legacy-placeholder.png', 'status' => 1,
        ]);
    }

    private function product(): Product
    {
        return Product::forceCreate([
            'english_name' => 'Book', 'bangla_name' => 'Book', 'slug' => 'taxonomy-book', 'stock' => 12,
            'current_price' => 100, 'mrp_price' => 100, 'purchase_price' => 50, 'product_type' => 'book',
        ]);
    }

    public function test_category_and_subcategory_create_process_images_and_preserve_extra_fields(): void
    {
        $this->postJson(route('categories.store'), [
            'name' => 'Science', 'slug' => 'science', 'type' => 'book', 'status' => 0,
            'description' => 'Category description', 'meta_title' => 'SEO title',
            'meta_description' => 'SEO description',
            'icon' => UploadedFile::fake()->image('icon.webp'),
            'cover_image' => UploadedFile::fake()->image('cover.png'),
            'meta_image' => UploadedFile::fake()->image('meta.jpg'),
        ])->assertOk();
        $category = Category::firstOrFail();
        foreach (['icon', 'cover_image', 'meta_image'] as $field) {
            $this->images[] = $category->{$field};
            $this->assertSame(IMAGETYPE_WEBP, exif_imagetype($this->imageRoot . '/' . $category->{$field}));
        }
        $this->assertEquals(0, $category->status);
        $this->assertSame('SEO title', $category->meta_title);
        $this->postJson(route('subcategories.store'), [
            'name' => 'Science child', 'slug' => 'science', 'category_id' => $category->id,
            'icon' => UploadedFile::fake()->image('sub.png'),
        ])->assertOk();
        $subcategory = Subcategory::firstOrFail();
        $this->images[] = $subcategory->icon;
        $this->assertEquals($category->id, $subcategory->category_id);
        $this->assertEquals(1, $subcategory->status);
    }

    public function test_child_create_rejects_cross_category_parent_and_accepts_matching_parent(): void
    {
        $category = $this->category();
        $other = $this->category('arts');
        $subcategory = $this->subcategory($category);
        $payload = [
            'name' => 'Mechanics', 'slug' => 'mechanics', 'category_id' => $other->id,
            'subcategory_id' => $subcategory->id, 'icon' => UploadedFile::fake()->image('child.jpg'),
        ];
        $this->postJson(route('childcategories.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('subcategory_id');
        $this->assertSame(0, ChildCategory::count());
        $payload['category_id'] = $category->id;
        $this->postJson(route('childcategories.store'), $payload)->assertOk();
        $child = ChildCategory::firstOrFail();
        $this->images[] = $child->icon;
        $this->postJson(route('childcategories.update', $child->id), [
            'name' => 'Updated', 'slug' => $child->slug, 'category_id' => $category->id,
            'subcategory_id' => $subcategory->id, 'status' => 0,
        ])->assertOk();
        $this->assertEquals(0, $child->fresh()->status);
    }

    public function test_subcategory_can_change_unused_parent_and_rejects_linked_reparenting(): void
    {
        $category = $this->category();
        $other = $this->category('arts');
        $subcategory = $this->subcategory($category);
        $this->get(route('subcategories.edit', $subcategory->id))->assertOk()->assertSee('subcategory-parent');
        $this->postJson(route('subcategories.update', $subcategory->id), [
            'name' => 'Moved', 'category_id' => $other->id,
        ])->assertOk();
        $this->assertEquals($other->id, $subcategory->fresh()->category_id);
        $this->assertSame('physics', $subcategory->fresh()->slug);
        $this->child($other, $subcategory);
        $this->postJson(route('subcategories.update', $subcategory->id), [
            'name' => 'Invalid move', 'category_id' => $category->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertSame('Moved', $subcategory->fresh()->name);
    }

    public function test_referenced_parent_and_product_taxonomy_deletions_are_blocked(): void
    {
        $category = $this->category();
        $subcategory = $this->subcategory($category);
        $child = $this->child($category, $subcategory);
        $this->getJson(route('categories.destroy', $category->id))->assertUnprocessable();
        $this->getJson(route('subcategories.destroy', $subcategory->id))->assertUnprocessable();
        $product = $this->product();
        DB::table('product_child_category')->insert(['product_id' => $product->id, 'child_category_id' => $child->id]);
        $this->getJson(route('childcategories.destroy', $child->id))->assertUnprocessable();
        $this->assertEquals(12, $product->fresh()->stock);
        DB::table('product_child_category')->delete();
        $this->getJson(route('childcategories.destroy', $child->id))->assertOk();
        DB::table('product_subcategory')->insert(['product_id' => $product->id, 'subcategory_id' => $subcategory->id]);
        $this->getJson(route('subcategories.destroy', $subcategory->id))->assertUnprocessable();
        DB::table('product_subcategory')->delete();
        $this->getJson(route('subcategories.destroy', $subcategory->id))->assertOk();
        DB::table('category_product')->insert(['product_id' => $product->id, 'category_id' => $category->id]);
        $product->delete();
        $this->getJson(route('categories.destroy', $category->id))->assertUnprocessable();
        $this->assertDatabaseHas('category_product', ['category_id' => $category->id]);
    }

    public function test_bulk_delete_is_atomic_and_checks_homepage_and_offer_links(): void
    {
        $free = $this->category();
        $used = $this->category('used');
        DB::table('category_sections')->insert(['category_id' => $used->id]);
        $token = base64_encode(json_encode([$free->id, $used->id]));
        $this->getJson(route('categories.destroy.all', ['token' => $token]))->assertUnprocessable();
        $this->assertSame(2, Category::count());
        DB::table('category_sections')->delete();
        DB::table('offer_discount_categories')->insert(['category_id' => $used->id, 'offer_discount_id' => 1]);
        $this->getJson(route('categories.destroy', $used->id))->assertUnprocessable();
        DB::table('offer_discount_categories')->delete();
        $this->getJson(route('categories.destroy.all', ['token' => $token]))->assertOk();
        $this->assertSame(0, Category::count());
        $this->getJson(route('categories.destroy.all', ['token' => 'invalid']))->assertUnprocessable();
    }

    public function test_image_replacement_and_unused_deletion_remove_only_committed_owned_files(): void
    {
        $this->postJson(route('categories.store'), [
            'name' => 'Image', 'slug' => 'image', 'type' => 'book',
            'icon' => UploadedFile::fake()->image('old.png'),
        ])->assertOk();
        $category = Category::firstOrFail();
        $old = $category->icon;
        $this->images[] = $old;
        $this->postJson(route('categories.update', $category->id), [
            'name' => 'New', 'type' => 'book', 'icon' => UploadedFile::fake()->image('new.png'),
        ])->assertOk();
        $new = $category->fresh()->icon;
        $this->images[] = $new;
        $this->assertFileDoesNotExist($this->imageRoot . '/' . $old);
        $this->assertFileExists($this->imageRoot . '/' . $new);
        $this->getJson(route('categories.destroy', $category->id))->assertOk();
        $this->assertFileDoesNotExist($this->imageRoot . '/' . $new);
    }

    public function test_failed_image_save_keeps_previous_file_and_cleans_new_upload(): void
    {
        $this->postJson(route('categories.store'), [
            'name' => 'Image', 'slug' => 'image', 'type' => 'book',
            'icon' => UploadedFile::fake()->image('existing.png'),
        ])->assertOk();
        $category = Category::firstOrFail();
        $previous = $category->icon;
        $this->images[] = $previous;
        $payload = [
            'name' => 'Image', 'type' => 'book', 'icon' => UploadedFile::fake()->image('failed.png'),
        ];
        $generated = null;
        Category::updating(function ($record) use (&$generated) {
            $generated = $record->icon;
            throw new RuntimeException('Simulated taxonomy save failure');
        });
        try {
            $this->postJson(route('categories.update', $category->id), $payload)->assertStatus(500);
            $this->assertNotNull($generated);
            $this->images[] = $generated;
            $this->assertFileDoesNotExist($this->imageRoot . '/' . $generated);
            $this->assertSame($previous, $category->fresh()->icon);
            $this->assertFileExists($this->imageRoot . '/' . $previous);
        } finally {
            Category::flushEventListeners();
        }
    }

    public function test_taxonomy_lists_count_filtered_rows_escape_names_and_keep_pagination_serials(): void
    {
        $category = $this->category();
        $this->category('other');
        $subcategory = $this->subcategory($category, '<script>physics</script>');
        $result = $this->postJson(route('subcategories.ajax.index'), [
            'search' => ['value' => 'physics'],
        ])->assertOk()->assertJsonPath('iTotalDisplayRecords', 1);
        $this->assertStringContainsString('&lt;script&gt;', $result->json('aaData.0.3'));
        $this->postJson(route('categories.ajax.index'), [
            'start' => 1, 'length' => 1, 'order' => [['dir' => 'asc']],
        ])->assertOk()->assertJsonPath('aaData.0.1', 2);
        $this->postJson(route('categories.ajax.index'), [
            'search' => ['value' => 'other'],
        ])->assertOk()->assertJsonPath('iTotalRecords', 2)->assertJsonPath('iTotalDisplayRecords', 1);
        $this->postJson(route('categories.ajax.index'), ['length' => -1])->assertOk()->assertJsonCount(2, 'aaData');
        $this->assertEquals($category->id, $subcategory->fresh()->category_id);
    }

    public function test_invalid_type_status_and_parent_are_rejected(): void
    {
        $category = $this->category();
        $this->postJson(route('categories.update', $category->id), [
            'name' => 'Invalid', 'type' => 'invalid', 'status' => 7,
        ])->assertUnprocessable()->assertJsonValidationErrors(['type', 'status']);
        $subcategory = $this->subcategory($category);
        $this->postJson(route('subcategories.update', $subcategory->id), [
            'name' => 'Invalid', 'category_id' => 99999,
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->postJson(route('categories.updateStatus'), ['id' => []])->assertUnprocessable();
        auth()->logout();
        $this->postJson(route('categories.store'))->assertUnauthorized();
    }

    public function test_linked_type_and_child_parent_changes_do_not_rewrite_existing_assignments(): void
    {
        $category = $this->category();
        $other = $this->category('other');
        $subcategory = $this->subcategory($category);
        $otherSubcategory = $this->subcategory($other, 'other-sub');
        $child = $this->child($category, $subcategory);
        $product = $this->product();
        DB::table('product_child_category')->insert(['product_id' => $product->id, 'child_category_id' => $child->id]);
        $this->postJson(route('categories.update', $category->id), [
            'name' => 'Invalid type change', 'type' => 'stationary',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson(route('childcategories.update', $child->id), [
            'name' => 'Invalid move', 'slug' => $child->slug, 'category_id' => $other->id,
            'subcategory_id' => $otherSubcategory->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertEquals($category->id, $child->fresh()->category_id);
        $this->assertSame('book', $category->fresh()->type);
        $this->assertDatabaseHas('product_child_category', ['product_id' => $product->id, 'child_category_id' => $child->id]);
    }

    public function test_category_and_subcategory_book_shortcuts_filter_the_existing_product_list(): void
    {
        $category = $this->category();
        $other = $this->category('arts');
        $subcategory = $this->subcategory($category);
        $product = $this->product();
        $product->categories()->attach($category->id);
        $product->subcategories()->attach($subcategory->id);
        $second = Product::forceCreate([
            'english_name' => 'Other book', 'bangla_name' => 'Other book', 'slug' => 'other-book',
            'current_price' => 100, 'mrp_price' => 100, 'purchase_price' => 50, 'stock' => 1,
        ]);
        $second->categories()->attach($other->id);
        $table = [
            'draw' => 1, 'start' => 0, 'length' => 10,
            'order' => [['column' => 0, 'dir' => 'asc']], 'search' => ['value' => ''],
        ];
        foreach (['category_id' => $category->id, 'subcategory_id' => $subcategory->id] as $field => $id) {
            $this->postJson(route('products.ajax.index'), array_replace($table, [$field => $id]))
                ->assertOk()->assertJsonPath('iTotalRecords', 1)->assertJsonCount(1, 'aaData');
        }
        $this->postJson(route('products.ajax.index'), array_replace($table, [
            'category_id' => $other->id, 'subcategory_id' => $subcategory->id,
        ]))->assertOk()->assertJsonPath('iTotalRecords', 0);
        $this->postJson(route('products.ajax.index'), array_replace($table, [
            'category_id' => $category->id, 'search' => ['value' => 'Other book'],
        ]))->assertOk()->assertJsonPath('iTotalRecords', 1)->assertJsonPath('iTotalDisplayRecords', 0);
        $this->postJson(route('products.ajax.index'), array_replace($table, ['category_id' => []]))
            ->assertUnprocessable();
        $categoryRows = $this->postJson(route('categories.ajax.index'), [
            'search' => ['value' => 'science'],
        ])->assertOk()->json('aaData');
        $this->assertStringContainsString('category_id=' . $category->id, $categoryRows[0][5]);
        $this->assertStringContainsString('Books (1)', $categoryRows[0][5]);
        $subcategoryRows = $this->postJson(route('subcategories.ajax.index'))->assertOk()->json('aaData');
        $this->assertStringContainsString('subcategory_id=' . $subcategory->id, $subcategoryRows[0][6]);
    }
}
