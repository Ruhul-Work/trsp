<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews)
    {
    }

    public function index()
    {
        return view('backend.modules.review.index');
    }

    public function ajaxIndex(Request $request)
    {
        $request->validate(['status' => 'nullable|in:0,1', 'product_id' => 'nullable|integer']);
        $start = max(0, (int) $request->input('start', 0));
        $length = max(1, min(100, (int) $request->input('length', 10)));
        $search = (string) $request->input('search.value', '');
        $query = Review::with('product');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('comment', 'like', '%' . $search . '%')
                    ->orWhereHas('product', function ($products) use ($search) {
                        $products->where('bangla_name', 'like', '%' . $search . '%')
                            ->orWhere('english_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $filtered = $query->count();
        $rows = [];
        foreach ($query->latest('id')->skip($start)->take($length)->get() as $index => $review) {
            $productName = $review->product ? ($review->product->bangla_name ?: $review->product->english_name) : 'General testimonial';
            $nextStatus = (int) $review->status === 1 ? 0 : 1;
            $rows[] = [
                '<label class="checkboxs"><input type="checkbox" class="checked-row" data-value="' . $review->id . '"><span class="checkmarks"></span></label>',
                $start + $index + 1,
                e($productName),
                e($review->name),
                e($review->rating ?? '-'),
                e($review->comment),
                (int) $review->status === 1 ? 'Published' : 'Pending / Hidden',
                '<div class="edit-delete-action">
                    <a class="btn btn-info review-row-action" href="' . route('review.edit', $review->id) . '"
                        title="Edit review" aria-label="Edit review">
                        <i class="fa fa-edit text-white" aria-hidden="true"></i>
                    </a>
                    <button type="button" class="btn btn-secondary review-status review-row-action"
                        data-id="' . $review->id . '" data-status="' . $nextStatus . '"
                        title="' . ($nextStatus ? 'Publish review' : 'Hide review') . '"
                        aria-label="' . ($nextStatus ? 'Publish review' : 'Hide review') . '">
                        <i class="fa ' . ($nextStatus ? 'fa-eye' : 'fa-eye-slash') . ' text-white" aria-hidden="true"></i>
                    </button>
                    <a class="btn btn-danger delete-btn review-row-action" href="' . route('review.destroy', $review->id) . '"
                        title="Delete review" aria-label="Delete review">
                        <i class="fa fa-trash text-white" aria-hidden="true"></i>
                    </a>
                </div>',
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'iTotalRecords' => Review::count(),
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $rows,
        ]);
    }

    public function create()
    {
        return view('backend.modules.review.form');
    }

    public function edit($id)
    {
        return view('backend.modules.review.form', ['review' => Review::with('product')->findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $review = $this->reviews->saveAdmin($request);
        return response()->json(['message' => 'Review saved successfully', 'id' => $review->id]);
    }

    public function editStore(Request $request, $id = null)
    {
        $data = Validator::make(['id' => $id ?? $request->input('id')], ['id' => 'required|integer'])->validate();
        $this->reviews->saveAdmin($request, (int) $data['id']);
        return response()->json(['message' => 'Review updated successfully']);
    }

    public function updateStatus(Request $request)
    {
        $data = $request->validate(['id' => 'required|integer', 'status' => 'required|in:0,1']);
        DB::transaction(function () use ($data) {
            $review = Review::whereKey($data['id'])->lockForUpdate()->firstOrFail();
            $review->status = $data['status'];
            $review->save();
        });
        return response()->json(['message' => 'Review publication updated successfully']);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Review::whereKey($id)->lockForUpdate()->firstOrFail()->delete();
        });
        return response()->json(['message' => 'Review deleted successfully', 'success' => true]);
    }

    public function destroyAll(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $ids = json_decode(base64_decode($request->token, true) ?: '', true);
        $data = Validator::make(['ids' => $ids], [
            'ids' => 'required|array|max:1000',
            'ids.*' => 'required|integer|min:1|distinct',
        ])->validate();
        DB::transaction(function () use ($data) {
            Review::whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get()->each->delete();
        });
        return response()->json(['message' => 'Selected reviews deleted successfully', 'success' => true]);
    }

    public function authorSearch(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:191']);
        return response()->json(Review::published()->where('name', 'like', '%' . $request->input('q', '') . '%')
            ->orderBy('name')->limit(20)->get()->map(fn ($review) => ['id' => $review->id, 'text' => $review->name]));
    }

    public function storeReview(Request $request)
    {
        return $this->store($request)->setStatusCode(201);
    }

    public function allReviews()
    {
        return response()->json(['data' => Review::published()->latest()->get()]);
    }

    public function singleReview($id)
    {
        return response()->json(['data' => Review::findOrFail($id)]);
    }

    public function reviewUpdate(Request $request, $id = null)
    {
        return $this->editStore($request, $id);
    }

    public function reviewDestroy($id)
    {
        return $this->destroy($id);
    }
}
