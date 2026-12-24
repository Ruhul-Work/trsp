<?php

namespace Tests\Feature;

use App\Jobs\ProcessStockUpdatesJob;
use App\Models\Product;
use App\Models\Tag;
use App\Models\Country;
use App\Models\Stock;
use App\Models\User;
use App\Models\Review;
use App\Models\ProductEditionGroup;
use App\Services\CartService;
use App\Services\ProductCatalogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    private array $imagePaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        $migrations = [
            '2026_08_25_105829_create_tags_table.php',
            '2026_08_25_105829_create_blogs_table.php',
            '2026_08_25_105829_create_blog_tag_table.php',
            '2026_08_25_105829_create_permissions_table.php',
            '2026_08_25_105829_create_role_table.php',
            '2026_08_25_105829_create_reviews_table.php',
            '2026_08_25_105829_create_stocks_table.php',
            '2026_08_25_105829_create_pending_stock_updates_table.php',
            '2026_08_25_105829_create_author_product_table.php',
            '2026_08_25_105829_create_category_product_table.php',
            '2026_08_25_105829_create_product_subcategory_table.php',
            '2026_08_25_105829_create_product_subject_table.php',
            '2026_08_25_105829_create_pages_table.php',
            '2026_08_25_105829_create_product_faqs_table.php',
            '2026_08_25_105829_create_product_videos_table.php',
            '2026_08_26_110000_create_child_categories_table.php',
            '2026_08_26_110100_create_academic_classes_table.php',
            '2026_08_26_110200_create_product_child_category_table.php',
            '2026_08_27_100000_create_product_class_table.php',
            '2026_08_29_100000_create_editions_table.php',
            '2026_08_29_100100_add_edition_id_to_products_table.php',
            '2026_08_29_100200_create_product_edition_groups_table.php',
            '2026_08_29_100300_create_product_edition_group_products_table.php',
            '2026_12_21_120000_extend_product_catalog_fields.php',
            '2026_12_23_120000_add_product_tag_management.php',
            '2026_12_23_120100_ensure_product_tag_transactions.php',
            '2026_12_23_130000_add_review_moderation.php',
        ];

        foreach ($migrations as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        Country::create(['name' => 'Bangladesh']);

        $this->actingAs(User::forceCreate([
            'name' => 'Catalog Test',
            'email' => 'catalog@example.test',
            'phone' => '01700000002',
            'password' => 'test-password',
            'is_admin' => 1,
            'user_role' => '1',
            'status' => 1,
        ]));
    }

    protected function tearDown(): void
    {
        foreach ($this->imagePaths as $path) {
            File::delete(base_path('../' . $path));
        }

        parent::tearDown();
    }

    public function test_product_create_saves_metadata_relations_images_and_opening_ledger(): void
    {
        $this->postJson(route('products.store'), $this->payload([
            'published_year' => 'February 2026',
            'classification' => 'award_winning',
            'subtitle' => 'Exam preparation',
            'exam_year' => '2027',
            'royal_id' => 'ROYAL-17',
            'sku' => 'SKU-17',
            'country_origin' => 'Bangladesh',
            'specifications' => ['Paperback', 'Full colour', ''],
            'return_policy' => 'Return damaged copies within seven days.',
            'product_tags' => 'science,ssc',
            'meta_keywords' => 'science,book',
            'meta_title' => 'Science preparation',
            'min_order_qty' => 2,
            'max_order_qty' => 12,
            'faq_question' => ['What edition?'],
            'faq_answer' => ['Latest edition'],
            'video_title' => ['Overview'],
            'video_link' => ['https://www.youtube.com/watch?v=abcdefghijk'],
            'thumb_image' => UploadedFile::fake()->image('cover.webp'),
            'pages_photos' => [UploadedFile::fake()->image('page.png'), UploadedFile::fake()->image('page-2.webp')],
        ]))->assertOk();

        $product = Product::firstOrFail();
        $this->imagePaths = array_merge([$product->thumb_image], $product->pages->pluck('pages_photos')->all());
        $this->assertSame('February 2026', $product->published_year);
        $this->assertSame('award_winning', $product->classification);
        $this->assertSame('SKU-17', $product->sku);
        $this->assertSame('Science preparation', $product->meta_title);
        $this->assertSame(['Paperback', 'Full colour'], $product->specificationItems());
        $this->assertSame('Bangladesh', $product->country_origin);
        $this->assertSame(2, $product->pages()->count());
        $this->assertEquals(88, $product->current_price);
        $this->assertEquals(20, $product->stock);
        $this->assertSame(1, $product->faqs()->count());
        $this->assertSame(1, $product->videos()->count());
        $this->assertDatabaseHas('stocks', ['product_id' => $product->id, 'stock_type' => 'initial', 'item_qty' => 20]);

        foreach ($this->imagePaths as $path) {
            $this->assertFileExists(base_path('../' . $path));
            $this->assertSame(IMAGETYPE_WEBP, exif_imagetype(base_path('../' . $path)));
        }

        app(ProcessStockUpdatesJob::class)->handle();
        $this->assertEquals(20, $product->fresh()->stock);
    }

    public function test_edits_record_adjustments_and_unchanged_forms_preserve_new_sales(): void
    {
        $this->postJson(route('products.store'), $this->payload())->assertOk();
        $product = Product::firstOrFail();

        $this->postJson(route('products.update', $product->id), $this->payload([
            'stock' => 15,
            'stock_original' => 20,
            'meta_title' => 'Edited title',
        ]))->assertOk();

        $this->assertDatabaseHas('stocks', ['product_id' => $product->id, 'stock_type' => 'adjustment', 'item_qty' => -5]);
        $this->assertSame('Edited title', $product->fresh()->meta_title);

        $this->movement($product, 'sale', 3);
        Product::whereKey($product->id)->update(['stock' => 12]);

        $this->postJson(route('products.update', $product->id), $this->payload([
            'stock' => 15,
            'stock_original' => 15,
        ]))->assertOk();

        $this->assertEquals(12, $product->fresh()->stock);

        $this->postJson(route('products.update', $product->id), $this->payload([
            'stock' => 30,
            'stock_original' => 15,
            'english_name' => 'Stale edit',
        ]))->assertUnprocessable()->assertJsonValidationErrors('stock');

        $this->assertSame('Science book', $product->fresh()->english_name);
        $this->assertSame(3, Stock::count());
        app(ProcessStockUpdatesJob::class)->handle();
        $this->assertEquals(12, $product->fresh()->stock);
    }

    public function test_stock_recalculation_includes_all_types_and_excludes_deleted_movements(): void
    {
        $this->postJson(route('products.store'), $this->payload())->assertOk();
        $product = Product::firstOrFail();
        $this->movement($product, 'purchase', 5);
        $this->movement($product, 'sale', 4);
        $this->movement($product, 'return', 1);
        $this->movement($product, 'adjustment', -2);
        $deleted = $this->movement($product, 'sale', 8);
        $deleted->delete();

        app(ProcessStockUpdatesJob::class)->handle();
        $this->assertEquals(20, $product->fresh()->stock);

        Stock::where('product_id', $product->id)->get()->each->delete();
        app(ProcessStockUpdatesJob::class)->handle();
        $this->assertEquals(0, $product->fresh()->stock);
        $this->assertDatabaseCount('pending_stock_updates', 0);
    }

    public function test_validation_rejects_bad_inputs_before_writing(): void
    {
        $this->postJson(route('products.store'), $this->payload([
            'classification' => 'invalid',
            'max_order_qty' => 1,
            'min_order_qty' => 2,
            'pages_photos' => [UploadedFile::fake()->create('page.pdf')],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['classification', 'max_order_qty', 'pages_photos.0']);

        $this->postJson(route('products.store'), $this->payload([
            'discount_amount' => 110,
        ]))->assertUnprocessable()->assertJsonValidationErrors('discount_amount');

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('stocks', 0);
    }

    public function test_sku_uniqueness_allows_its_owner_to_edit(): void
    {
        $this->postJson(route('products.store'), $this->payload(['sku' => 'BOOK-1']))->assertOk();
        $product = Product::firstOrFail();
        $this->postJson(route('products.update', $product->id), $this->payload(['sku' => 'BOOK-1']))->assertOk();
        $this->postJson(route('products.store'), $this->payload(['slug' => 'other-book', 'sku' => 'BOOK-1']))
            ->assertUnprocessable()->assertJsonValidationErrors('sku');
    }

    public function test_specifications_support_legacy_text_repeatable_edits_and_removal(): void
    {
        $longSpecification = str_repeat('A', 9990);
        $this->postJson(route('products.store'), $this->payload(['specifications' => "Paperback\n" . $longSpecification]))->assertOk();
        $product = Product::firstOrFail();
        $this->assertSame(['Paperback', $longSpecification], $product->specificationItems());

        $this->postJson(route('products.update', $product->id), $this->payload([
            'specifications' => $product->specificationItems(),
        ]))->assertOk();

        $this->postJson(route('products.update', $product->id), $this->payload([
            'specifications' => ['Revised edition', 'Includes answers'],
        ]))->assertOk();
        $this->assertSame(['Revised edition', 'Includes answers'], $product->fresh()->specificationItems());

        $this->postJson(route('products.update', $product->id), $this->payload(['specifications' => ['']]))->assertOk();
        $this->assertSame([], $product->fresh()->specificationItems());
    }

    public function test_country_origin_requires_an_existing_country_and_preserves_old_values(): void
    {
        $this->postJson(route('products.store'), $this->payload(['country_origin' => 'Unknown country']))
            ->assertUnprocessable()->assertJsonValidationErrors('country_origin');

        $this->postJson(route('products.store'), $this->payload(['country_origin' => 'Bangladesh']))->assertOk();
        $product = Product::firstOrFail();
        Country::where('name', 'Bangladesh')->update(['name' => 'Renamed country']);
        $this->postJson(route('products.update', $product->id), $this->payload(['country_origin' => 'Bangladesh']))->assertOk();
        $this->assertSame('Bangladesh', $product->fresh()->country_origin);
    }

    public function test_transaction_rolls_back_stock_metadata_and_uploaded_files(): void
    {
        $service = app(ProductCatalogService::class);
        $path = null;

        try {
            $service->transaction(function () use ($service, &$path) {
                $path = $service->uploadImage(UploadedFile::fake()->image('cover.png'), 'products/thumbs');
                $product = new Product();
                $product->english_name = 'Rollback book';
                $product->bangla_name = 'Rollback book';
                $product->slug = 'rollback-book';
                $product->mrp_price = 100;
                $service->save($product, ['stock' => 7], true);
                throw new \RuntimeException('Rollback test');
            });
            $this->fail('The transaction should fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Rollback test', $exception->getMessage());
        }

        $this->assertFileDoesNotExist(base_path('../' . $path));
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('pending_stock_updates', 0);
    }

    public function test_cart_and_direct_order_share_product_quantity_limits(): void
    {
        $this->postJson(route('products.store'), $this->payload(['min_order_qty' => 2, 'max_order_qty' => 12]))->assertOk();
        $product = Product::firstOrFail();
        $cart = app(CartService::class);

        foreach ([1, 13, 2.5, 0] as $quantity) {
            try {
                $cart->validateProductQuantity($product, $quantity);
                $this->fail('Invalid quantity was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('quantity', $exception->errors());
            }
        }

        $cart->validateProductQuantity($product, 12);
        $this->assertSame(12, $product->maximumOrderQuantity());
        $this->assertSame(2, $product->minimumOrderQuantity());
    }

    public function test_multiple_preview_pages_can_be_replaced_on_edit(): void
    {
        $this->postJson(route('products.store'), $this->payload([
            'pages_photos' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.png')],
        ]))->assertOk();
        $product = Product::firstOrFail();
        $oldPaths = $product->pages()->pluck('pages_photos')->all();
        $this->imagePaths = $oldPaths;

        $this->postJson(route('products.update', $product->id), $this->payload([
            'pages_photos' => [UploadedFile::fake()->image('third.webp'), UploadedFile::fake()->image('fourth.webp')],
        ]))->assertOk();
        $newPaths = $product->pages()->pluck('pages_photos')->all();
        $this->imagePaths = array_merge($oldPaths, $newPaths);
        $this->assertCount(2, $newPaths);

        foreach ($oldPaths as $path) {
            $this->assertFileDoesNotExist(base_path('../' . $path));
        }
        foreach ($newPaths as $path) {
            $this->assertFileExists(base_path('../' . $path));
        }
    }

    public function test_bundle_catalog_metadata_saves_without_a_separate_opening_stock(): void
    {
        $this->postJson(route('products.store'), $this->payload())->assertOk();
        $book = Product::firstOrFail();
        $tag = Tag::create(['name' => 'Bundle tag']);
        $bundleData = $this->payload([
            'slug' => 'science-bundle',
            'isBundle' => 1,
            'bundle_product_id' => [$book->id],
            'name' => [$book->english_name],
            'bundle_current_price' => [88],
            'quantity' => [2],
            'classification' => 'must_read',
            'country_origin' => 'Bangladesh',
            'specifications' => ['Two books', 'Study guide'],
            'tag_ids_present' => 1,
            'tag_ids' => [$tag->id],
        ]);
        $this->postJson(route('products.bundle.store'), $bundleData)->assertOk();
        $bundle = Product::where('slug', 'science-bundle')->firstOrFail();
        $this->assertEquals(1, $bundle->isBundle);
        $this->assertSame(['Two books', 'Study guide'], $bundle->specificationItems());
        $this->assertEquals([$tag->id], $bundle->tags->modelKeys());
        $this->assertSame(0, Stock::where('product_id', $bundle->id)->count());

        $bundleData['specifications'] = ['Updated set'];
        $bundleData['tag_ids'] = [];
        $this->postJson(route('products.bundle.update', $bundle->id), $bundleData)->assertOk();
        $this->assertSame(['Updated set'], $bundle->fresh()->specificationItems());
        $this->assertSame([], $bundle->fresh()->tags->modelKeys());
        $this->assertEquals(2, $bundle->bundleProducts()->first()->quantity);
    }

    public function test_catalog_fields_render_countries_repeatable_specs_and_multiple_upload(): void
    {
        $tag = Tag::create(['name' => 'Selected tag']);
        $this->view('backend.modules.product.catalog_fields', ['countries' => Country::all(), 'selectedTags' => collect([$tag])])
            ->assertSee('name="country_origin"', false)
            ->assertSee('value="Bangladesh"', false)
            ->assertSee('name="specifications[]"', false)
            ->assertSee('Add Specification')
            ->assertSee('product-specification-delete', false)
            ->assertSee('name="tag_ids[]"', false)
            ->assertSee('data-bs-target="#add-product-tag"', false)
            ->assertSee('value="' . $tag->id . '" selected>Selected tag</option>', false)
            ->assertSee('id="product-preview-pages"', false)
            ->assertSee('name="pages_photos[]" multiple', false);
    }

    public function test_tag_crud_search_uniqueness_and_soft_delete(): void
    {
        $response = $this->postJson(route('tags.store'), ['name' => ' Science '])->assertOk();
        $tag = Tag::firstOrFail();
        $response->assertJsonPath('tag.id', $tag->id)->assertJsonPath('tag.text', 'Science');
        $this->assertSame('Science', $tag->name);
        $this->assertEquals(auth()->id(), $tag->created_by);
        $this->postJson(route('tags.store'), ['name' => 'Science'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson(route('tags.update', $tag->id), ['name' => 'SSC Science'])->assertOk();
        $this->getJson(route('tags.search', ['q' => 'SSC']))->assertOk()->assertJsonPath('results.0.text', 'SSC Science');
        $this->postJson(route('tags.ajax.index'), ['draw' => 1, 'search' => ['value' => 'SSC']])
            ->assertOk()->assertJsonPath('iTotalDisplayRecords', 1);
        $this->getJson(route('tags.destroy', $tag->id))->assertOk();
        $this->assertSoftDeleted('tags', ['id' => $tag->id]);
        $this->getJson(route('tags.search', ['q' => 'SSC']))->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_product_tags_save_replace_clear_and_preserve_legacy_text(): void
    {
        $first = Tag::create(['name' => 'Science']);
        $second = Tag::create(['name' => 'SSC']);
        $this->postJson(route('products.store'), $this->payload([
            'tag_ids_present' => 1,
            'tag_ids' => [$first->id, $second->id],
            'product_tags' => 'earlier text',
        ]))->assertOk();
        $product = Product::firstOrFail();
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $product->tags->modelKeys());
        $this->getJson(route('tags.destroy', $first->id))->assertUnprocessable()->assertJsonValidationErrors('tag');

        $this->postJson(route('products.update', $product->id), $this->payload([
            'tag_ids_present' => 1, 'tag_ids' => [$second->id],
        ]))->assertOk();
        $this->assertEquals([$second->id], $product->fresh()->tags->modelKeys());
        $this->assertSame('earlier text', $product->fresh()->product_tags);

        $this->postJson(route('products.update', $product->id), $this->payload(['tag_ids_present' => 1]))->assertOk();
        $this->assertSame([], $product->fresh()->tags->modelKeys());
        $this->getJson(route('tags.destroy', $first->id))->assertOk();
        $this->postJson(route('products.update', $product->id), $this->payload([
            'tag_ids_present' => 1, 'tag_ids' => [$first->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors('tag_ids.0');
    }

    public function test_invalid_tag_ids_roll_back_product_creation_and_duplicate_links_are_rejected(): void
    {
        $tag = Tag::create(['name' => 'Science']);
        $this->postJson(route('products.store'), $this->payload(['tag_ids' => [999999]]))
            ->assertUnprocessable()->assertJsonValidationErrors('tag_ids.0');
        $this->postJson(route('products.store'), $this->payload(['tag_ids' => [$tag->id, $tag->id]]))
            ->assertUnprocessable()->assertJsonValidationErrors('tag_ids.0');
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('stocks', 0);
    }

    public function test_blog_links_and_bulk_delete_preserve_used_tags_atomically(): void
    {
        $unused = Tag::create(['name' => 'Unused']);
        $used = Tag::create(['name' => 'Blog tag']);
        DB::table('blog_tag')->insert(['blog_id' => 100, 'tag_id' => $used->id]);
        $this->getJson(route('tags.destroy', $used->id))->assertUnprocessable();
        $this->getJson(route('tags.destroy.all', [
            'token' => base64_encode(json_encode([$unused->id, $used->id])),
        ]))->assertUnprocessable();
        $this->assertNotNull(Tag::find($unused->id));
        $this->assertNotNull(Tag::find($used->id));
    }

    public function test_tag_routes_require_authentication_and_permissions(): void
    {
        auth()->logout();
        $this->getJson(route('tags.search'))->assertUnauthorized();
        $user = User::firstOrFail();
        $user->user_role = '2';
        $user->user_permission = '';
        $user->save();
        $this->actingAs($user)->getJson(route('tags.search'))->assertForbidden();
    }

    public function test_fractional_mrp_rounds_consistently_when_the_rounded_price_exceeds_mrp(): void
    {
        $this->postJson(route('products.store'), $this->payload([
            'mrp_price' => 99.6,
            'current_price' => 100,
            'discount_amount' => 0,
        ]))->assertOk();
        $this->assertEquals(100, Product::firstOrFail()->current_price);
    }

    public function test_upcoming_and_preorder_classifications_set_matching_order_availability(): void
    {
        foreach (['upcoming', 'pre_order'] as $classification) {
            $this->postJson(route('products.store'), $this->payload([
                'slug' => $classification . '-book',
                'classification' => $classification,
                'stock_status' => 'in_stock',
            ]))->assertOk();
            $this->assertSame($classification, Product::where('slug', $classification . '-book')->firstOrFail()->stock_status);
        }
    }

    public function test_stock_report_filters_movements_but_keeps_the_full_current_balance(): void
    {
        $this->postJson(route('products.store'), $this->payload(['bangla_name' => '<script>book</script>']))->assertOk();
        $product = Product::firstOrFail();
        Stock::where('product_id', $product->id)->update(['stock_entry_date' => '2026-01-01']);
        $sale = $this->movement($product, 'sale', 4);
        $sale->stock_entry_date = '2026-02-01';
        $sale->save();
        $this->movement($product, 'adjustment', -2);
        $this->movement($product, 'return', 1);
        $this->movement($product, 'purchase', 3)->delete();

        $result = $this->postJson(route('stocks.ajax'), [
            'datetimes' => '2026-02-01 - 2026-02-01',
        ])->assertOk()->assertJsonPath('iTotalDisplayRecords', 1)->json('aaData.0');
        $this->assertStringContainsString('&lt;script&gt;', $result[2]);
        $this->assertStringContainsString('Qty: 4', $result[5]);
        $this->assertStringContainsString('>15</span>', $result[6]);
        $this->assertSame(0, $result[7]);
        $this->assertSame(0, $result[8]);
        $this->postJson(route('stocks.ajax'), ['start' => 100])
            ->assertJsonPath('iTotalDisplayRecords', 1)->assertJsonPath('aaData', []);
        $this->postJson(route('stocks.ajax'), ['datetimes' => '2026-02-30 - 2026-03-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('datetimes');
    }

    public function test_stock_refresh_preserves_legacy_and_bundle_balances_and_zeros_deleted_history(): void
    {
        $legacy = Product::forceCreate(['english_name' => 'Legacy', 'bangla_name' => 'Legacy', 'slug' => 'legacy', 'stock' => 17, 'isBundle' => 0]);
        $bundle = Product::forceCreate(['english_name' => 'Bundle', 'bangla_name' => 'Bundle', 'slug' => 'bundle', 'stock' => 99, 'isBundle' => 1]);
        $empty = Product::forceCreate(['english_name' => 'Empty', 'bangla_name' => 'Empty', 'slug' => 'empty', 'stock' => 20, 'isBundle' => 0]);
        $this->movement($empty, 'initial', 20)->delete();
        $this->movement($bundle, 'initial', 2);
        $this->postJson(route('trigger.stocks.update'))->assertOk();
        $this->assertEquals(17, $legacy->fresh()->stock);
        $this->assertEquals(99, $bundle->fresh()->stock);
        $this->assertEquals(0, $empty->fresh()->stock);
        $this->postJson(route('stocks.ajax'))->assertJsonPath('iTotalRecords', 2);
        $this->getJson(route('trigger.stocks.update'))->assertStatus(405);
        auth()->logout();
        $this->postJson(route('trigger.stocks.update'))->assertUnauthorized();
    }

    public function test_customer_reviews_require_approval_and_published_ratings_follow_moderation(): void
    {
        $this->postJson(route('products.store'), $this->payload())->assertOk();
        $product = Product::firstOrFail();
        $data = ['name' => 'Reader', 'rating' => 5, 'comment' => 'Useful book'];
        $this->postJson(route('submit-review', $product->id), $data)
            ->assertOk()->assertJsonPath('status', 'pending')->assertJsonPath('html', '');
        $review = Review::firstOrFail();
        $this->assertEquals(0, $review->status);
        $this->assertSame(0, $product->reviews()->count());
        $this->getJson('/api/all-review')->assertJsonCount(0, 'data');
        $this->postJson(route('submit-review', $product->id), $data)->assertUnprocessable();
        $this->postJson(route('review.updateStatus'), ['id' => $review->id, 'status' => 1])->assertOk();
        $this->assertSame(1, $product->reviews()->count());
        $this->assertEquals(5, $product->reviews()->avg('rating'));
        $this->getJson('/api/all-review')->assertJsonCount(1, 'data');
        $this->postJson(route('review.updateStatus'), ['id' => $review->id, 'status' => 0])->assertOk();
        $this->assertSame(0, $product->reviews()->count());
        $this->getJson(route('review.destroy', $review->id))->assertOk();
        $this->assertSoftDeleted('reviews', ['id' => $review->id]);
        $this->assertEquals(auth()->id(), Review::withTrashed()->findOrFail($review->id)->deleted_by);
        $this->postJson(route('submit-review', $product->id), $data)->assertOk();
    }

    public function test_review_admin_crud_filter_validation_and_public_api_permissions(): void
    {
        $response = $this->postJson(route('review.store'), [
            'name' => '<b>Reader</b>', 'comment' => str_repeat('Long testimonial ', 100),
        ])->assertOk();
        $id = $response->json('id');
        $this->assertEquals(1, Review::findOrFail($id)->status);
        $this->postJson(route('review.ajax'), ['status' => 1])
            ->assertOk()->assertJsonPath('iTotalDisplayRecords', 1)
            ->assertJsonPath('aaData.0.3', '&lt;b&gt;Reader&lt;/b&gt;');
        $this->get(route('review.create'))->assertOk()->assertSee('Create new review');
        $this->get(route('review.edit', $id))->assertOk();
        $this->postJson(route('review.update'), [
            'id' => $id, 'name' => 'Edited', 'comment' => 'Edited comment', 'status' => 0,
        ])->assertOk();
        $this->postJson(route('review.ajax'), ['status' => 1])->assertJsonPath('iTotalDisplayRecords', 0);
        $this->postJson(route('review.updateStatus'), ['id' => $id, 'status' => 9])->assertUnprocessable();
        $this->postJson(route('review.store'), ['name' => 'Invalid', 'comment' => 'Invalid', 'rating' => 6])
            ->assertUnprocessable();
        $this->getJson(route('review.all.delete', ['token' => base64_encode(json_encode([$id]))]))->assertOk();
        $this->assertSoftDeleted('reviews', ['id' => $id]);
        auth()->logout();
        $this->postJson('/api/store-review', ['name' => 'Public', 'comment' => 'Blocked'])->assertUnauthorized();
        $this->postJson('/api/review-update/' . $id)->assertUnauthorized();
        $this->getJson('/api/review-destroy/' . $id)->assertUnauthorized();
        $this->postJson(route('submit-review', 1))->assertUnauthorized();
    }

    public function test_review_submission_rejects_invalid_rating_and_inactive_products(): void
    {
        $this->postJson(route('products.store'), $this->payload())->assertOk();
        $product = Product::firstOrFail();
        $this->postJson(route('submit-review', $product->id), [
            'name' => 'Reader', 'rating' => 0, 'comment' => 'Invalid rating',
        ])->assertUnprocessable();
        $product->update(['status' => 0]);
        $this->postJson(route('submit-review', $product->id), [
            'name' => 'Reader', 'rating' => 5, 'comment' => 'Inactive product',
        ])->assertNotFound();
        $this->assertSame(0, Review::count());
    }

    public function test_edition_family_navigation_is_bidirectional_without_sharing_stock_or_price(): void
    {
        $products = collect();
        foreach ([10, 20, 30] as $index => $stock) {
            $products->push(Product::forceCreate([
                'english_name' => 'Edition ' . $index, 'bangla_name' => 'Edition ' . $index, 'slug' => 'edition-' . $index,
                'stock' => $stock, 'current_price' => 100 + $stock, 'status' => 1, 'isBundle' => 0,
            ]));
        }
        $group = ProductEditionGroup::create([
            'title' => 'Edition family', 'status' => 1, 'main_product_id' => $products[0]->id,
        ]);
        foreach ($products as $index => $product) {
            $group->groupProducts()->create(['product_id' => $product->id, 'sort_order' => $index]);
        }
        $this->assertSame([$products[1]->id, $products[2]->id], $products[0]->linkedEditionProducts(true)->pluck('id')->all());
        $this->assertSame([$products[2]->id, $products[0]->id], $products[1]->linkedEditionProducts()->pluck('id')->all());
        $this->assertSame([$products[1]->id, $products[0]->id], $products[2]->linkedEditionProducts()->pluck('id')->all());
        $this->assertCount(0, $products[2]->linkedEditionProducts(true));
        $products[1]->update(['status' => 0]);
        $this->assertSame([$products[0]->id], $products[2]->fresh()->linkedEditionProducts()->pluck('id')->all());
        $products[0]->delete();
        $this->assertCount(0, $products[2]->fresh()->linkedEditionProducts());
        $group->update(['status' => 0]);
        $this->assertCount(0, $products[1]->fresh()->linkedEditionProducts());
        $this->assertEquals(30, $products[2]->fresh()->stock);
        $this->assertEquals(130, $products[2]->fresh()->current_price);
        $this->assertSame(0, Stock::count());
    }

    public function test_edition_linking_routes_validate_members_and_keep_ordered_independent_products(): void
    {
        foreach (['base', 'second', 'third'] as $slug) {
            $this->postJson(route('products.store'), $this->payload(['slug' => $slug]))->assertOk();
        }
        $products = Product::orderBy('id')->get();
        $payload = [
            'main_product_id' => $products[0]->id,
            'product_id' => [$products[1]->id, $products[2]->id],
            'sort_order' => [1, 2],
        ];
        $this->postJson(route('edition-linking.store'), array_diff_key($payload, ['sort_order' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('sort_order');
        $this->postJson(route('edition-linking.store'), $payload)->assertOk();
        $group = ProductEditionGroup::firstOrFail();
        $this->assertSame('Science book', $group->title);
        $this->assertSame([0, 1, 2], $group->groupProducts->pluck('sort_order')->all());
        $this->postJson(route('edition-linking.store'), $payload)->assertUnprocessable();
        $this->postJson(route('edition-linking.update', $group->id), array_replace($payload, [
            'sort_order' => [1, 1],
        ]))->assertUnprocessable();
        $this->assertSame([0, 1, 2], $group->fresh()->groupProducts->pluck('sort_order')->all());
        $this->postJson(route('edition-linking.update', $group->id), array_replace($payload, [
            'product_id' => [$products[2]->id], 'sort_order' => [1],
        ]))->assertOk();
        $this->assertSame([$products[0]->id, $products[2]->id], $group->fresh()->groupProducts->pluck('product_id')->all());
        $this->assertCount(0, $products[1]->fresh()->linkedEditionProducts());
        $this->assertEquals([20, 20, 20], $products->map(fn ($product) => $product->fresh()->stock)->all());
        $this->assertSame(3, Stock::count());
        $this->getJson(route('edition-linking.destroy', $group->id))->assertOk();
        $this->assertCount(0, $products[0]->fresh()->linkedEditionProducts());
        $this->assertSame(3, Product::count());
    }

    public function test_partial_admin_update_cannot_clear_a_product_review_rating(): void
    {
        $this->postJson(route('products.store'), $this->payload())->assertOk();
        $response = $this->postJson(route('review.store'), [
            'name' => 'Reader', 'comment' => 'Product review',
            'product_id' => Product::firstOrFail()->id, 'rating' => 5,
        ])->assertOk();
        $this->postJson(route('review.update'), [
            'id' => $response->json('id'), 'name' => 'Reader',
            'comment' => 'Partial update', 'rating' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->assertEquals(5, Review::findOrFail($response->json('id'))->rating);
        $user = User::firstOrFail();
        $user->user_role = '2';
        $user->user_permission = '';
        $user->save();
        $this->actingAs($user)->postJson(route('trigger.stocks.update'))->assertForbidden();
        $this->postJson(route('review.updateStatus'), [
            'id' => $response->json('id'), 'status' => 1,
        ])->assertForbidden();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'english_name' => 'Science book',
            'bangla_name' => 'Science book',
            'slug' => 'science-book',
            'status' => 1,
            'product_type' => 'book',
            'classification' => 'regular',
            'purchase_price' => 50,
            'mrp_price' => 100,
            'current_price' => 87.5,
            'discount_type' => 'percentage',
            'discount_amount' => 12.5,
            'show_discount' => 1,
            'stock' => 20,
            'stock_status' => 'in_stock',
            'min_order_qty' => 1,
        ], $overrides);
    }

    private function movement(Product $product, string $type, int $quantity): Stock
    {
        $stock = new Stock();
        $stock->product_id = $product->id;
        $stock->stock_type = $type;
        $stock->stock_entry_date = now()->toDateString();
        $stock->item_qty = $quantity;
        $stock->item_price = 0;
        $stock->item_subtotal = 0;
        $stock->item_description = 'Test movement';
        $stock->save();

        return $stock;
    }
}
