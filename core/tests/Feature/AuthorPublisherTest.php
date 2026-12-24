<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\HomeCategory;
use App\Models\Product;
use App\Models\Publisher;
use App\Models\User;
use App\Services\TaxonomyService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AuthorPublisherTest extends TestCase
{
    private string $imageRoot;
    private array $images = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->imageRoot = sys_get_temp_dir() . '/royal-people-test-' . bin2hex(random_bytes(8));
        $this->app->bind(TaxonomyService::class, fn () => new TaxonomyService($this->imageRoot));
        foreach ([
            '2026_08_25_105829_create_permissions_table.php',
            '2026_08_25_105829_create_role_table.php',
            '2026_08_25_105829_create_author_product_table.php',
            '2026_08_25_105829_create_category_product_table.php',
            '2026_08_25_105829_create_author_sections_table.php',
            '2026_08_25_105829_create_publisher_sections_table.php',
            '2026_08_26_110000_create_child_categories_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $this->actingAs(User::forceCreate([
            'name' => 'People Test', 'email' => 'people@example.test', 'phone' => '01700000006',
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

    private function master(string $class, string $slug)
    {
        return $class::forceCreate([
            'name' => $slug, 'slug' => $slug, 'status' => 1, 'icon' => 'legacy-placeholder.png',
        ]);
    }

    private function product(string $slug, ?Publisher $publisher = null): Product
    {
        return Product::forceCreate([
            'english_name' => $slug, 'bangla_name' => $slug, 'slug' => $slug,
            'current_price' => 100, 'mrp_price' => 100, 'purchase_price' => 50,
            'stock' => 12, 'publisher_id' => $publisher?->id,
        ]);
    }

    public function test_create_update_and_soft_delete_keep_metadata_and_real_webp_images(): void
    {
        foreach (['authors' => Author::class, 'publishers' => Publisher::class] as $kind => $class) {
            $this->postJson(route($kind . '.store'), [
                'name' => 'First ' . $kind, 'slug' => 'first-' . $kind, 'status' => 1,
                'description' => '<p>Full biography or publication description</p>',
                'meta_title' => 'SEO', 'meta_description' => 'Description',
                'icon' => UploadedFile::fake()->image('icon.jpg'),
                'cover_image' => UploadedFile::fake()->image('cover.png'),
                'meta_image' => UploadedFile::fake()->image('meta.webp'),
            ])->assertCreated();
            $record = $class::firstOrFail();
            foreach (['icon', 'cover_image', 'meta_image'] as $field) {
                $this->images[] = $record->{$field};
                $this->assertSame(IMAGETYPE_WEBP, exif_imagetype($this->imageRoot . '/' . $record->{$field}));
            }
            $this->get(route($kind . '.edit', encrypt($record->id)))->assertOk();
            $this->postJson(route($kind . '.update'), [
                'id' => $record->id, 'name' => 'Edited ' . $kind, 'status' => 0,
            ])->assertCreated();
            $fresh = $record->fresh();
            $this->assertSame('first-' . $kind, $fresh->slug);
            $this->assertSame('SEO', $fresh->meta_title);
            $this->assertStringContainsString('Full biography', $fresh->description);
            $this->getJson(route($kind . '.destroy', encrypt($record->id)))->assertOk();
            $this->assertSoftDeleted($kind, ['id' => $record->id, 'deleted_by' => auth()->id()]);
            $this->assertFileExists($this->imageRoot . '/' . $fresh->icon);
        }
    }

    public function test_slug_status_and_file_validation_fail_before_writes(): void
    {
        foreach (['authors' => Author::class, 'publishers' => Publisher::class] as $kind => $class) {
            $record = $this->master($class, 'existing-' . $kind);
            $this->postJson(route($kind . '.store'), [
                'name' => 'Duplicate', 'slug' => $record->slug,
                'icon' => UploadedFile::fake()->image('valid.png'),
            ])->assertUnprocessable()->assertJsonValidationErrors('slug');
            $record->delete();
            $this->postJson(route($kind . '.store'), [
                'name' => 'Invalid', 'slug' => $record->slug, 'status' => 8,
                'icon' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain'),
            ])->assertUnprocessable()->assertJsonValidationErrors(['slug', 'status', 'icon']);
            $this->assertSame(1, $class::withTrashed()->count());
        }
    }

    public function test_linked_products_and_homepage_sections_protect_deletion_including_deleted_products(): void
    {
        $author = $this->master(Author::class, 'author');
        $publisher = $this->master(Publisher::class, 'publisher');
        $product = $this->product('book', $publisher);
        $product->authors()->attach($author->id);
        $product->delete();
        $this->getJson(route('authors.destroy', encrypt($author->id)))->assertUnprocessable();
        $this->getJson(route('publishers.destroy', encrypt($publisher->id)))->assertUnprocessable();
        DB::table('author_product')->delete();
        DB::table('author_sections')->insert(['author_id' => $author->id]);
        $this->getJson(route('authors.destroy', encrypt($author->id)))->assertUnprocessable();
        DB::table('products')->where('id', $product->id)->update(['publisher_id' => null]);
        DB::table('publisher_sections')->insert(['publisher_id' => $publisher->id]);
        $this->getJson(route('publishers.destroy', encrypt($publisher->id)))->assertUnprocessable();
        $this->assertEquals(12, $product->fresh()->stock);
    }

    public function test_publisher_has_many_products_and_both_homepage_inverse_relations_use_real_columns(): void
    {
        $author = $this->master(Author::class, 'author');
        $publisher = $this->master(Publisher::class, 'publisher');
        $this->product('first', $publisher);
        $this->product('second', $publisher);
        $section = HomeCategory::forceCreate(['name' => 'Section']);
        DB::table('author_sections')->insert(['author_id' => $author->id, 'home_author_id' => $section->id]);
        DB::table('publisher_sections')->insert(['publisher_id' => $publisher->id, 'home_publisher_id' => $section->id]);
        $this->assertSame(2, $publisher->products()->count());
        $this->assertSame($section->id, $author->homeCategory()->firstOrFail()->id);
        $this->assertSame($section->id, $publisher->homeCategory()->firstOrFail()->id);
    }

    public function test_bulk_delete_is_atomic_and_validates_tokens_for_both_masters(): void
    {
        foreach (['authors' => Author::class, 'publishers' => Publisher::class] as $kind => $class) {
            $free = $this->master($class, 'free-' . $kind);
            $used = $this->master($class, 'used-' . $kind);
            $table = $kind === 'authors' ? 'author_sections' : 'publisher_sections';
            $key = $kind === 'authors' ? 'author_id' : 'publisher_id';
            DB::table($table)->insert([$key => $used->id]);
            $token = base64_encode(json_encode([$free->id, $used->id]));
            $this->getJson(route($kind . '.all.delete', ['token' => $token]))->assertUnprocessable();
            $this->assertSame(2, $class::count());
            DB::table($table)->delete();
            $this->getJson(route($kind . '.all.delete', ['token' => $token]))->assertOk();
            $this->assertSame(0, $class::count());
            $this->getJson(route($kind . '.all.delete', ['token' => 'invalid']))->assertUnprocessable();
        }
    }

    public function test_lists_escape_names_count_all_and_filtered_rows_and_export_all(): void
    {
        foreach (['authors' => Author::class, 'publishers' => Publisher::class] as $kind => $class) {
            $record = $this->master($class, 'first-' . $kind);
            $record->name = '<script>First ' . $kind . '</script>';
            $record->save();
            $this->master($class, 'second-' . $kind);
            $response = $this->postJson(route($kind . '.ajax'), ['search' => ['value' => 'First']])
                ->assertOk()->assertJsonPath('iTotalRecords', 2)->assertJsonPath('iTotalDisplayRecords', 1);
            $this->assertStringContainsString('&lt;script&gt;', $response->json('aaData.0.2'));
            $this->assertStringContainsString('</div>', $response->json('aaData.0.2'));
            $this->postJson(route($kind . '.ajax'), ['start' => 1, 'length' => 1])
                ->assertOk()->assertJsonPath('aaData.0.1', 2);
            $this->postJson(route($kind . '.ajax'), ['length' => -1])->assertOk()->assertJsonCount(2, 'aaData');
        }
    }

    public function test_product_shortcuts_filter_author_publisher_and_combined_selection(): void
    {
        $author = $this->master(Author::class, 'author');
        $publisher = $this->master(Publisher::class, 'publisher');
        $other = $this->master(Publisher::class, 'other');
        $first = $this->product('first', $publisher);
        $first->authors()->attach($author->id);
        $this->product('second', $other);
        $table = ['draw' => 1, 'start' => 0, 'length' => 10,
            'order' => [['column' => 0, 'dir' => 'asc']], 'search' => ['value' => '']];
        foreach (['author_id' => $author->id, 'publisher_id' => $publisher->id] as $field => $id) {
            $this->postJson(route('products.ajax.index'), array_replace($table, [$field => $id]))
                ->assertOk()->assertJsonPath('iTotalRecords', 1)->assertJsonCount(1, 'aaData');
        }
        $this->postJson(route('products.ajax.index'), array_replace($table, [
            'author_id' => $author->id, 'publisher_id' => $other->id,
        ]))->assertOk()->assertJsonPath('iTotalRecords', 0);
        $authors = $this->postJson(route('authors.ajax'))->assertOk()->json('aaData');
        $this->assertStringContainsString('author_id=' . $author->id, $authors[0][4]);
        $publishers = $this->postJson(route('publishers.ajax'), ['order' => [['dir' => 'asc']]])->assertOk()->json('aaData');
        $this->assertStringContainsString('Books (1)', $publishers[0][5]);
    }

    public function test_search_status_invalid_ids_and_role_protection(): void
    {
        foreach (['authors' => Author::class, 'publishers' => Publisher::class] as $kind => $class) {
            $active = $this->master($class, 'active-' . $kind);
            $inactive = $this->master($class, 'inactive-' . $kind);
            $inactive->status = 0;
            $inactive->save();
            $this->getJson(route($kind . '.search'))->assertOk()->assertJsonCount(1);
            $this->getJson(route($kind . '.edit', 'invalid'))->assertNotFound();
            $this->postJson(route($kind . '.update'), ['id' => 999999, 'name' => 'Missing'])->assertNotFound();
            $statusRoute = $kind === 'authors' ? 'author.updateStatus' : 'publishers.updateStatus';
            $this->postJson(route($statusRoute), ['id' => []])->assertUnprocessable();
            $this->postJson(route($statusRoute), ['id' => $active->id])->assertOk();
            $this->assertEquals(0, $active->fresh()->status);
        }
        $user = auth()->user();
        $user->user_role = '2';
        $user->user_permission = '';
        $user->save();
        $this->postJson(route('authors.store'))->assertForbidden();
        $this->postJson(route('publishers.store'))->assertForbidden();
    }
}
