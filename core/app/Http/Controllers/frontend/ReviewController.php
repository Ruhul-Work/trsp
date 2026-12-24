<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ReviewService;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews)
    {
    }

    public function submitReview(Request $request, $productId)
    {

        if (!Auth::check()) {
            return response()->json(['message' => 'Please log in first to write review'], 401);
        }

        $this->reviews->submit($request, (int) $productId);

        return response()->json([
            'html' => '',
            'status' => 'pending',
            'message' => 'Your review was submitted and is awaiting approval.',
        ]);
    }





}
