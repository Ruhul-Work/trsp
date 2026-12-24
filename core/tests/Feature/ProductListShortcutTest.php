<?php

namespace Tests\Feature;

use App\Models\Edition;
use App\Models\Product;
use App\Models\Subject;
use App\Models\User;
use Tests\TestCase;

/**
 * Edition / Subject "Books" shortcuts: the Edition and Subject lists link to the product list,
 * and the product list DataTable endpoint filters by edition_id / subject_id.
 */
class ProductListShortcutTest extends TestCase
{
    private Edition $firstEdition;
    private Edition $secondEdition;
    private Subject $physics;

    protected function setUp(): void
    {
        parent::setUp();

        $migrations = [
            '2026_08_25_105829_create_permissions_table.php',
            '2026_08_25_105829_create_role_table.php',
            '2026_08_25_105829_create_category_product_table.php',
            '2026_08_25_105829_create_product_subject_table.php',
            '2026_08_26_110100_create_academic_classes_table.php',
            '2026_08_26_111100_create_class_subject_table.php',
            '2026_08_29_100000_create_editions_table.php',
            '2026_08_29_100100_add_edition_id_to_products_table.php',
        ];

        foreach ($migrations as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        $this->actingAs(User::forceCreate([
            'name' => 'Shortcut Test',
            'email' => 'shortcut@example.test',
            'phone' => '01700000004',
            'password' => 'test-password',
            'is_admin' => 1,
            'user_role' => '1',
            'status' => 1,
        ]));

        $this->firstEdition = Edition::forceCreate(['name' => 'First Edition', 'slug' => 'first-edition', 'status' => 1, 'sort_order' => 1]);
        $this->secondEdition = Edition::forceCreate(['name' => 'Second Edition', 'slug' => 'second-edition', 'status' => 1, 'sort_order' => 2]);
        $this->physics = Subject::forceCreate(['name' => 'Physics', 'slug' => 'physics', 'icon' => 'physics.png', 'status' => 1]);
        $chemistry = Subject::forceCreate(['name' => 'Chemistry', 'slug' => 'chemistry', 'icon' => 'chemistry.png', 'status' => 1]);

        $this->makeProduct('Physics Part 1', $this->firstEdition, $this->physics);
        $this->makeProduct('Physics Part 2', $this->firstEdition, $this->physics);
        $this->makeProduct('Chemistry Guide', $this->firstEdition, $chemistry);
        $this->makeProduct('Physics Revised', $this->secondEdition, $this->physics);
        $this->makeProduct('No Edition Book', null, null);
    }

    public function test_product_list_without_filters_returns_every_product(): void
    {
        $response = $this->postJson(route('products.ajax.index'), $this->tableRequest())->assertOk();

        $this->assertSame(5, $response->json('iTotalRecords'));
        $this->assertSame(5, $response->json('iTotalDisplayRecords'));
        $this->assertCount(5, $response->json('aaData'));
    }

    public function test_edition_filter_returns_only_that_editions_products(): void
    {
        $response = $this->postJson(route('products.ajax.index'), $this->tableRequest([
            'edition_id' => $this->firstEdition->id,
        ]))->assertOk();

        $this->assertSame(3, $response->json('iTotalRecords'));
        $this->assertSame(3, $response->json('iTotalDisplayRecords'));
        $this->assertSame(
            ['Chemistry Guide', 'Physics Part 1', 'Physics Part 2'],
            $this->productNames($response->json('aaData'))
        );
    }

    public function test_subject_filter_returns_only_that_subjects_products(): void
    {
        $response = $this->postJson(route('products.ajax.index'), $this->tableRequest([
            'subject_id' => $this->physics->id,
        ]))->assertOk();

        $this->assertSame(3, $response->json('iTotalRecords'));
        $this->assertSame(
            ['Physics Part 1', 'Physics Part 2', 'Physics Revised'],
            $this->productNames($response->json('aaData'))
        );
    }

    public function test_search_inside_a_filter_keeps_correct_totals_on_later_pages(): void
    {
        // Page 2 with one row per page: the totals must not drop to zero because of paging.
        $response = $this->postJson(route('products.ajax.index'), $this->tableRequest([
            'subject_id' => $this->physics->id,
            'search' => ['value' => 'Part'],
            'start' => 1,
            'length' => 1,
        ]))->assertOk();

        $this->assertSame(3, $response->json('iTotalRecords'));
        $this->assertSame(2, $response->json('iTotalDisplayRecords'));
        $this->assertCount(1, $response->json('aaData'));
    }

    public function test_invalid_filter_value_is_rejected(): void
    {
        $this->postJson(route('products.ajax.index'), $this->tableRequest([
            'edition_id' => 'not-a-number',
        ]))->assertUnprocessable()->assertJsonValidationErrors('edition_id');
    }

    public function test_edition_list_links_each_edition_to_its_filtered_products(): void
    {
        $response = $this->postJson(route('editions.ajax.index'), $this->tableRequest(['order' => [['column' => 0, 'dir' => 'asc']]]))
            ->assertOk();

        $firstRow = $response->json('aaData.0');
        $productsCell = $firstRow[5];

        $this->assertStringContainsString(route('products.index', ['edition_id' => $this->firstEdition->id]), $productsCell);
        $this->assertStringContainsString('>3', preg_replace('/\s+/', '', $productsCell));
    }

    public function test_subject_list_links_each_subject_to_its_filtered_products(): void
    {
        $response = $this->postJson(route('subjects.ajax.index'), $this->tableRequest(['order' => [['column' => 0, 'dir' => 'asc']]]))
            ->assertOk();

        $physicsRow = $response->json('aaData.0');
        $productsCell = $physicsRow[6];

        $this->assertStringContainsString(route('products.index', ['subject_id' => $this->physics->id]), $productsCell);
        $this->assertStringContainsString('>3', preg_replace('/\s+/', '', $productsCell));
    }

    private function makeProduct(string $name, ?Edition $edition, ?Subject $subject): Product
    {
        $product = Product::forceCreate([
            'english_name' => $name,
            'bangla_name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name),
            'edition_id' => $edition?->id,
            'isBundle' => 0,
            'status' => 1,
        ]);

        if ($subject) {
            $product->subjects()->attach($subject->id);
        }

        return $product;
    }

    /**
     * The request a server-side DataTable sends, ordered by id ascending by default.
     */
    private function tableRequest(array $overrides = []): array
    {
        return array_merge([
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'order' => [['column' => 0, 'dir' => 'asc']],
            'search' => ['value' => ''],
        ], $overrides);
    }

    /**
     * Reads the English product names out of the rendered product cells, sorted for stable comparison.
     */
    private function productNames(array $rows): array
    {
        $names = array_map(function (array $row) {
            preg_match_all('/target="_blank" style="display: block;">([^<]*)</', $row[1], $matches);

            return $matches[1][1] ?? '';
        }, $rows);

        sort($names);

        return $names;
    }
}
