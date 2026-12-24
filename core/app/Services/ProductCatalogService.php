<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Tag;
use App\Models\Country;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Throwable;

class ProductCatalogService
{
    private array $uploadedPaths = [];

    public function transaction(callable $callback): mixed
    {
        $this->uploadedPaths = [];

        try {
            return DB::transaction($callback);
        } catch (Throwable $exception) {
            foreach ($this->uploadedPaths as $path) {
                File::delete(base_path('../' . $path));
            }

            throw $exception;
        } finally {
            $this->uploadedPaths = [];
        }
    }

    public function uploadImage(UploadedFile $file, string $directory, ?string $watermark = null, int $quality = 80): string
    {
        $path = 'uploads/' . $directory . '/' . now()->format('Y/m/d') . '/' . Str::random(32) . '.webp';
        $absolutePath = base_path('../' . $path);
        File::ensureDirectoryExists(dirname($absolutePath));
        $this->uploadedPaths[] = $path;

        $image = (new ImageManager(new Driver()))->read($file->getPathname());

        if ($watermark && is_file(base_path('../' . $watermark))) {
            $image->place(base_path('../' . $watermark), 'center');
        }

        $image->toWebp($quality)->save($absolutePath);

        return $path;
    }

    public function deleteImageAfterCommit(string $path): void
    {
        if (!str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
            return;
        }

        DB::afterCommit(function () use ($path) {
            File::delete(base_path('../' . $path));
        });
    }

    public function validate(Request $request, ?int $productId = null): array
    {
        $countryRules = ['nullable', 'string', 'max:150'];
        $savedCountry = $productId ? Product::whereKey($productId)->value('country_origin') : null;
        if (!$savedCountry || $request->input('country_origin') !== $savedCountry) {
            $countryRules[] = Rule::exists(Country::class, 'name');
        }

        $data = $request->validate([
            'classification' => 'sometimes|required|in:regular,upcoming,pre_order,award_winning,must_read',
            'subtitle' => 'nullable|string|max:255',
            'exam_year' => 'nullable|string|max:100',
            'royal_id' => 'nullable|string|max:100',
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products')->ignore($productId)],
            'min_order_qty' => 'sometimes|required|integer|min:1',
            'max_order_qty' => 'nullable|integer|min:1|gte:min_order_qty',
            'specifications' => is_array($request->input('specifications')) ? 'nullable|array|max:100' : 'nullable|string|max:10000',
            'specifications.*' => 'nullable|string|max:10000',
            'return_policy' => 'nullable|string|max:10000',
            'product_tags' => 'nullable|string|max:2000',
            'tag_ids_present' => 'sometimes|accepted',
            'tag_ids' => 'nullable|array|max:100',
            'tag_ids.*' => ['integer', 'distinct', Rule::exists('tags', 'id')->whereNull('deleted_at')],
            'meta_keywords' => 'nullable|string|max:2000',
            'country_origin' => $countryRules,
            'stock' => $productId ? 'sometimes|required|integer' : 'sometimes|required|integer|min:0',
            'stock_original' => 'sometimes|required|integer',
            'pages_photos' => 'nullable|array|max:30',
            'pages_photos.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'disallowed_payment_methods.*' => 'integer|exists:payment_methods,id',
            'faq_question.*' => 'nullable|string',
            'faq_answer.*' => 'nullable|string',
            'video_title.*' => 'nullable|string|max:255',
            'video_link.*' => 'nullable|url|max:2048',
            'order_instruction1' => 'nullable|string',
            'order_instruction2' => 'nullable|string',
            'book_size' => 'nullable|string|max:100',
        ]);

        if (is_array($data['specifications'] ?? null)) {
            $items = array_map(fn ($item) => trim((string) $item), $data['specifications']);
            $items = array_values(array_filter($items, fn ($item) => $item !== ''));

            if (array_sum(array_map('mb_strlen', $items)) > 10000) {
                throw ValidationException::withMessages(['specifications' => 'Specifications may not exceed 10,000 characters in total.']);
            }

            $data['specifications'] = $items ? json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null;
        }

        $maximum = (int) ($data['max_order_qty'] ?? (get_option('max_order') ?: 10));
        if ((int) ($data['min_order_qty'] ?? 1) > $maximum) {
            throw ValidationException::withMessages([
                'max_order_qty' => 'Set a maximum quantity at least equal to the minimum quantity.',
            ]);
        }

        $discountLimit = $request->input('discount_type') === 'percentage' ? 100 : (float) $request->input('mrp_price');

        if ((float) $request->input('discount_amount') > $discountLimit) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Discount exceeds the allowed price or percentage.',
            ]);
        }

        return $data;
    }

    public function save(Product $product, array $data, bool $creating): void
    {
        $fields = ['classification', 'subtitle', 'exam_year', 'royal_id', 'sku',
            'min_order_qty', 'max_order_qty', 'specifications', 'return_policy',
            'product_tags', 'meta_keywords', 'country_origin'];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $product->setAttribute($field, $data[$field]);
            }
        }

        // Keep the saved base selling price consistent with the storefront calculation.
        $discount = 0;
        if ($product->discount_type === 'percentage') {
            $discount = (float) $product->mrp_price * (float) $product->discount_amount / 100;
        } elseif ($product->discount_type === 'amount') {
            $discount = (float) $product->discount_amount;
        }

        $product->current_price = max(0, round((float) $product->mrp_price - $discount));

        if (in_array($product->classification, ['upcoming', 'pre_order'], true)) {
            $product->stock_status = $product->classification;
        }

        $product->save();

        if (isset($data['tag_ids_present']) || array_key_exists('tag_ids', $data)) {
            $tagIds = array_map('intval', $data['tag_ids'] ?? []);
            $tags = Tag::whereKey($tagIds)->orderBy('id')->lockForUpdate()->get();

            if ($tags->count() !== count($tagIds)) {
                throw ValidationException::withMessages(['tag_ids' => 'A selected tag is no longer available. Reload and select again.']);
            }

            $product->tags()->sync($tagIds);
        }

        if ($product->isBundle || !array_key_exists('stock', $data)) {
            return;
        }

        $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $target = (int) $data['stock'];
        $original = (int) ($data['stock_original'] ?? $lockedProduct->stock);

        // A metadata-only edit must not overwrite sales made while the form was open.
        if (!$creating && $target === $original) {
            return;
        }

        if (!$creating && (int) $lockedProduct->stock !== $original) {
            throw ValidationException::withMessages([
                'stock' => 'Stock changed while this form was open. Reload the product before adjusting stock.',
            ]);
        }

        $ledger = (int) Stock::where('product_id', $product->id)
            ->selectRaw('COALESCE(SUM(' . StockLedgerService::QUANTITY_SQL . '), 0) AS quantity')
            ->value('quantity');

        if ($target !== $ledger || $creating) {
            $movement = new Stock();
            $movement->product_id = $product->id;
            $movement->stock_type = $creating ? 'initial' : 'adjustment';
            $movement->stock_entry_date = now()->toDateString();
            $movement->item_qty = $target - $ledger;
            $movement->item_price = $product->purchase_price ?? 0;
            $movement->item_subtotal = 0;
            $movement->item_description = $creating ? 'Opening product stock' : 'Manual product stock adjustment';
            $movement->save();
        }

        $lockedProduct->stock = $target;
        $lockedProduct->save();
        $product->stock = $target;
    }
}
