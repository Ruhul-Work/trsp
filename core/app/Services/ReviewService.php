<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Throwable;

class ReviewService
{
    public function submit(Request $request, int $productId): Review
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        return DB::transaction(function () use ($request, $productId, $data) {
            $product = Product::whereKey($productId)->where('status', 1)->lockForUpdate()->firstOrFail();

            if (Review::where('product_id', $product->id)->where('user_id', $request->user()->id)->exists()) {
                throw ValidationException::withMessages(['comment' => 'You have already submitted a review for this product.']);
            }

            $review = new Review();
            $review->product_id = $product->id;
            $review->user_id = $request->user()->id;
            $review->name = $data['name'];
            $review->rating = $data['rating'];
            $review->comment = $data['comment'];
            $review->status = 0;
            $review->save();

            return $review;
        });
    }

    public function saveAdmin(Request $request, ?int $id = null): Review
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'comment' => 'required|string',
            'product_id' => 'nullable|integer|exists:products,id',
            'rating' => 'nullable|required_with:product_id|integer|min:1|max:5',
            'status' => 'sometimes|required|in:0,1',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:2048',
        ]);
        $uploadedPath = null;

        try {
            return DB::transaction(function () use ($request, $data, $id, &$uploadedPath) {
                $review = $id ? Review::whereKey($id)->lockForUpdate()->firstOrFail() : new Review();
                $review->name = $data['name'];
                $review->comment = $data['comment'];
                foreach (['product_id', 'rating', 'status'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $review->{$field} = $data[$field];
                    }
                }
                $review->status ??= 1;

                if ($review->product_id && $review->rating === null) {
                    throw ValidationException::withMessages([
                        'rating' => 'A product review requires a rating.',
                    ]);
                }

                if ($request->hasFile('image')) {
                    $uploadedPath = 'uploads/review/image/' . now()->format('Y/m/d') . '/' . Str::random(32) . '.webp';
                    $absolutePath = base_path('../' . $uploadedPath);
                    File::ensureDirectoryExists(dirname($absolutePath));
                    ImageManager::gd()->read($request->file('image')->getPathname())->toWebp(80)->save($absolutePath);
                    $oldPath = $review->image;
                    $review->image = $uploadedPath;
                    if ($oldPath && str_starts_with($oldPath, 'uploads/') && !str_contains($oldPath, '..')) {
                        DB::afterCommit(fn () => File::delete(base_path('../' . $oldPath)));
                    }
                }

                $review->save();
                return $review;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath) {
                File::delete(base_path('../' . $uploadedPath));
            }
            throw $exception;
        }
    }
}
