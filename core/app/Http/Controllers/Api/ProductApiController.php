<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    public function getProducts(Request $request)
    {
        // Token check
        $token = $request->bearerToken();

        if ($token !== 'EM@APIPRODUCT123@!#') {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized! Invalid token.',
            ], 401);
        }

        $products = Product::with('categories:id,name')->select(
            'id',
            'english_name',
            'bangla_name',
            'thumb_image',
            'current_price as price',
            'short_description as key_feature',
            'description',
            'slug',
            'stock_status',
            'product_type as course'
        )->get();

        return response()->json([
            'status'  => true,
            'message' => 'Products fetched successfully',
            'data'    => $products,
        ]);
    }
}
