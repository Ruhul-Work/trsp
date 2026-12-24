<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SubcategoryValidationTest extends TestCase
{
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::forceCreate([
            'name' => 'Subcategory Test',
            'email' => 'subcategory@example.test',
            'phone' => '01700000003',
            'password' => 'test-password',
            'is_admin' => 1,
            'user_role' => '1',
            'status' => 1,
        ]));

        $this->category = Category::forceCreate([
            'name' => 'Science',
            'slug' => 'science',
            'type' => 'book',
            'icon' => 'existing-category.png',
            'status' => 1,
        ]);
    }

    public function test_duplicate_subcategory_slug_is_rejected_before_upload_or_insert(): void
    {
        Subcategory::create([
            'category_id' => $this->category->id,
            'name' => 'Physics',
            'slug' => 'physics',
            'icon' => 'existing-subcategory.png',
            'status' => 1,
        ]);

        $this->postJson(route('subcategories.store'), [
            'category_id' => $this->category->id,
            'name' => 'Another physics',
            'slug' => 'physics',
            'status' => 1,
            'icon' => UploadedFile::fake()->image('icon.jpg'),
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');

        $this->assertSame(1, Subcategory::count());
        $this->assertDatabaseHas('subcategories', ['slug' => 'physics', 'name' => 'Physics']);
    }

    public function test_category_slug_does_not_count_as_a_subcategory_slug_collision(): void
    {
        // Omit the icon to inspect validation without invoking the legacy upload converter.
        $this->postJson(route('subcategories.store'), [
            'category_id' => $this->category->id,
            'name' => 'Science subcategory',
            'slug' => $this->category->slug,
            'status' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('icon')
            ->assertJsonMissingValidationErrors('slug');

        $this->assertSame(0, Subcategory::count());
    }

    public function test_invalid_slug_shapes_are_rejected_without_writing_records(): void
    {
        foreach ([['array-value'], str_repeat('s', 256), ''] as $slug) {
            $this->postJson(route('subcategories.store'), [
                'category_id' => $this->category->id,
                'name' => 'Invalid slug',
                'slug' => $slug,
            ])->assertUnprocessable()->assertJsonValidationErrors('slug');
        }

        $this->assertSame(0, Subcategory::count());
    }

    public function test_existing_edit_keeps_the_slug_and_category_unchanged(): void
    {
        $subcategory = Subcategory::create([
            'category_id' => $this->category->id,
            'name' => 'Physics',
            'slug' => 'physics',
            'icon' => 'existing-subcategory.png',
            'status' => 1,
        ]);

        $this->postJson(route('subcategories.update', $subcategory->id), [
            'name' => 'Physics revised',
            'status' => 1,
        ])->assertOk();

        $this->assertDatabaseHas('subcategories', [
            'id' => $subcategory->id,
            'name' => 'Physics revised',
            'slug' => 'physics',
            'category_id' => $this->category->id,
            'icon' => 'existing-subcategory.png',
        ]);
    }
}
