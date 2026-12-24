<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Author;
use App\Models\Publisher;
use App\Models\Product;
use App\Models\ChildCategory;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Throwable;

class TaxonomyService
{
    private string $imageRoot;

    public function __construct(?string $imageRoot = null)
    {
        $this->imageRoot = rtrim($imageRoot ?? dirname(base_path()), '/\\');
    }

    private function modelClass(string $kind): string
    {
        return match ($kind) {
            'category' => Category::class,
            'subcategory' => Subcategory::class,
            'childcategory' => ChildCategory::class,
            'authors' => Author::class,
            'publishers' => Publisher::class,
            default => throw new \InvalidArgumentException('Unknown taxonomy type.'),
        };
    }

    public function save(Request $request, string $kind, ?int $id = null): Model
    {
        $class = $this->modelClass($kind);
        $table = (new $class())->getTable();
        $hasParent = in_array($kind, ['subcategory', 'childcategory'], true);
        $maxLength = $kind === 'childcategory' ? 191 : 255;
        $slugRule = Rule::unique($table, 'slug');
        if ($id !== null) {
            $slugRule->ignore($id);
        }
        $rules = [
            'name' => 'required|string|max:' . $maxLength,
            'slug' => ['required', 'string', 'max:' . $maxLength, $slugRule],
            'status' => 'sometimes|nullable|in:0,1',
            'description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:' . $maxLength,
            'meta_description' => 'nullable|string',
            'icon' => ($id ? 'nullable' : 'required') . '|image|mimes:jpeg,jpg,png,webp|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'meta_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];
        if ($id !== null && $kind !== 'childcategory') {
            array_unshift($rules['slug'], 'sometimes');
        }
        if ($kind === 'category') {
            $rules['type'] = 'required|in:book,stationary';
        } elseif ($hasParent) {
            $rules['category_id'] = ['required', 'integer', Rule::exists('categories', 'id')];
            if ($id !== null && $kind === 'subcategory') {
                array_unshift($rules['category_id'], 'sometimes');
            }
        }
        if ($kind === 'childcategory') {
            $rules['subcategory_id'] = [
                'required',
                'integer',
                Rule::exists('subcategories', 'id')->where('category_id', $request->input('category_id')),
            ];
        }
        $data = $request->validate($rules);
        $uploads = [];

        try {
            return DB::transaction(function () use ($request, $kind, $id, $class, $data, $hasParent, &$uploads) {
                // Lock parents before descendants, consistently with delete/reparent operations.
                $existing = $id ? $class::findOrFail($id) : null;
                $categoryId = $hasParent ? ($data['category_id'] ?? $existing?->category_id) : null;
                if ($hasParent) {
                    Category::whereKey($categoryId)->lockForUpdate()->firstOrFail();
                }
                if ($kind === 'childcategory') {
                    Subcategory::whereKey($data['subcategory_id'])
                        ->where('category_id', $categoryId)->lockForUpdate()->firstOrFail();
                }
                $record = $id ? $class::whereKey($id)->lockForUpdate()->firstOrFail() : new $class();
                $parentChanged = $id && (
                    ($kind === 'category' && $record->type !== $data['type'])
                    || ($hasParent && (int) $record->category_id !== (int) $categoryId)
                    || ($kind === 'childcategory' && (int) $record->subcategory_id !== (int) $data['subcategory_id'])
                );
                if ($parentChanged && $this->isReferenced($kind, $record->id)) {
                    throw ValidationException::withMessages([
                        $kind === 'category' ? 'type' : 'category_id' =>
                            'This item is already in use. Remove its links before changing its parent or type.',
                    ]);
                }

                $record->name = $data['name'];
                foreach (['slug', 'status', 'description', 'meta_title', 'meta_description'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $record->{$field} = $data[$field];
                    }
                }
                $record->status ??= 1;
                if ($kind === 'category') {
                    $record->type = $data['type'];
                } elseif ($hasParent) {
                    $record->category_id = $categoryId;
                }
                if ($kind === 'childcategory') {
                    $record->subcategory_id = $data['subcategory_id'];
                }

                foreach (['icon' => 'icons', 'cover_image' => 'cover_images', 'meta_image' => 'meta_images'] as $field => $folder) {
                    if (!$request->hasFile($field)) {
                        continue;
                    }
                    $path = 'uploads/' . $kind . '/' . $folder . '/' . now()->format('Y/m/d')
                        . '/' . Str::random(32) . '.webp';
                    $uploads[] = $path;
                    $absolutePath = $this->imageRoot . '/' . $path;
                    File::ensureDirectoryExists(dirname($absolutePath));
                    ImageManager::gd()->read($request->file($field)->getPathname())->toWebp(80)->save($absolutePath);
                    $previous = $record->{$field};
                    $record->{$field} = $path;
                    if ($previous) {
                        DB::afterCommit(fn () => $this->removeUnusedImage($previous, $kind));
                    }
                }
                $record->save();
                return $record;
            });
        } catch (Throwable $exception) {
            foreach ($uploads as $path) {
                File::delete($this->imageRoot . '/' . $path);
            }
            throw $exception;
        }
    }

    private function isReferenced(string $kind, int $id): bool
    {
        if ($kind === 'publishers' && Product::withTrashed()->where('publisher_id', $id)->exists()) {
            return true;
        }
        if ($kind === 'category' && (Subcategory::where('category_id', $id)->exists()
            || ChildCategory::where('category_id', $id)->exists())) {
            return true;
        }
        if ($kind === 'subcategory' && ChildCategory::where('subcategory_id', $id)->exists()) {
            return true;
        }
        $references = match ($kind) {
            'category' => ['category_product' => 'category_id', 'category_sections' => 'category_id',
                'offer_discount_categories' => 'category_id'],
            'subcategory' => ['product_subcategory' => 'subcategory_id'],
            'childcategory' => ['product_child_category' => 'child_category_id'],
            'authors' => ['author_product' => 'author_id', 'author_sections' => 'author_id'],
            'publishers' => ['publisher_sections' => 'publisher_id'],
        };
        foreach ($references as $table => $column) {
            // Some installations do not have the optional offer/home-section tables yet.
            if (Schema::hasTable($table) && DB::table($table)->where($column, $id)->exists()) {
                return true;
            }
        }
        return false;
    }

    public function deleteMany(string $kind, array $ids): void
    {
        $class = $this->modelClass($kind);
        DB::transaction(function () use ($class, $kind, $ids) {
            $records = $class::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($records->count() !== count(array_unique($ids))) {
                throw ValidationException::withMessages(['ids' => 'One or more selected items no longer exist.']);
            }
            foreach ($records as $record) {
                if ($this->isReferenced($kind, $record->id)) {
                    throw ValidationException::withMessages([
                        'ids' => 'An item is linked to products, descendants, homepage sections or offers. Remove its links before deleting.',
                    ]);
                }
            }
            foreach ($records as $record) {
                $images = [$record->icon, $record->cover_image, $record->meta_image];
                $record->delete();
                // Soft-deleted authors/publishers retain their images for history or restoration.
                if (in_array($kind, ['authors', 'publishers'], true)) {
                    continue;
                }
                DB::afterCommit(function () use ($images, $kind) {
                    foreach ($images as $path) {
                        if ($path) {
                            $this->removeUnusedImage($path, $kind);
                        }
                    }
                });
            }
        });
    }

    public function bulkIds(Request $request): array
    {
        $request->validate(['token' => 'required|string']);
        $ids = json_decode(base64_decode($request->token, true) ?: '', true);
        return Validator::make(['ids' => $ids], [
            'ids' => 'required|array|min:1|max:1000',
            'ids.*' => 'required|integer|min:1|distinct',
        ])->validate()['ids'];
    }

    private function removeUnusedImage(string $path, string $kind): void
    {
        if (!str_starts_with(strtolower($path), 'uploads/' . strtolower($kind) . '/') || str_contains($path, '..')) {
            return;
        }
        foreach ([Category::class, Subcategory::class, ChildCategory::class, Author::class, Publisher::class] as $class) {
            $records = in_array($class, [Author::class, Publisher::class], true)
                ? $class::withTrashed()
                : $class::query();
            if ($records->where(function ($query) use ($path) {
                $query->where('icon', $path)->orWhere('cover_image', $path)->orWhere('meta_image', $path);
            })->exists()) {
                return;
            }
        }
        File::delete($this->imageRoot . '/' . $path);
    }
}
