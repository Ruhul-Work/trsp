<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Services\TaxonomyService;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private TaxonomyService $taxonomy)
    {
    }


    public function index()
    {


        return view('backend.modules.category.index');

    }


    public function ajaxIndex(Request $request)
    {
        $draw = (int) $request->input('draw', 0);
        $row = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $search = (string) $request->input('search.value', '');
        $query = Category::withCount('products');
        $totalRecords = (clone $query)->count();
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $totalDRecords = (clone $query)->count();
        $query->orderBy('id', $direction);
        if ($length !== -1) {
            $query->skip($row)->take(max(1, min(5000, $length)));
        } else {
            $row = 0;
        }
        $records = $query->get();
        $allData = [];

        foreach ($records as $key => $category) {


            $data = [];


            $data[] = '<label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $category->id . '">
                <span class="checkmarks"></span>
            </label>';

            $data[] = $row + $key + 1;


            $data[] = '<div class="productimgname">
    <a href="javascript:void(0);" class="product-img stock-img">
        <img src="' . e(image($category->icon)) . '" alt="icon">
    </a>
    <a href="javascript:void(0);">' . e($category->name) . '</a>
</div>';


            $data[] = '<a class="product-img" >
            <img src="' . e(image($category->cover_image)) . '" alt="cover_image" style="height: 50px!important;">
            </a>';


            $data[] = e($category->description);
            $data[] = '<a class="btn btn-outline-info btn-sm" href="'
                . route('products.index', ['category_id' => $category->id]) . '">Books ('
                . (int) $category->products_count . ')</a>';

            $data[] = '<span class="badge changeStatus ' . ($category->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '" style="cursor:pointer;" data-category-id="' . $category->id . '">' . ($category->status == 1 ? 'Active' : 'Inactive') . '</span>';


            $data[] = '
            <div class="action-table-data">
            <div class="edit-delete-action">

                <a class="btn btn-info me-2 p-2" href="' . route('categories.edit', $category->id) . '">
                <i  class="fa fa-edit text-white"></i>
                </a>
                <a class="btn btn-danger delete-btn p-2 " href="' . route('categories.destroy', $category->id) . '">
                    <i  class="fa fa-trash text-white"></i>
                </a>
            </div>
            </div>';


            $allData[] = $data;
        }

        $response = [
            "draw" => intval($draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $totalDRecords,
            "aaData" => $allData
        ];

        return response()->json($response);
    }


    public function create()
    {


        return view('backend.modules.category.create');

    }

    public function store(Request $request)
    {
        $this->taxonomy->save($request, 'category');

        return response()->json(['message' => 'Category added successfully'], 200);
    }

    public function edit($id)
    {
        $category = Category::findOrFail($id);

        return view('backend.modules.category.edit', ['category' => $category]);
    }


    public function update(Request $request, $id)
    {
        $this->taxonomy->save($request, 'category', (int) $id);

        return response()->json(['message' => 'Category updated successfully'], 200);
    }

    public function destroy($id)
    {
        Category::findOrFail($id);
        $this->taxonomy->deleteMany('category', [(int) $id]);

        return response()->json(['message' => 'Category deleted successfully', 'success' => true]);
    }

    public function destroyAll(Request $request)
    {
        $this->taxonomy->deleteMany('category', $this->taxonomy->bulkIds($request));

        return response()->json(['message' => 'Selected items deleted successfully', 'success' => true]);
    }

    public function updateStatus(Request $request)
    {
        $request->validate(['id' => 'required|integer|min:1']);
        $id = $request->id;
        $category = Category::findOrFail($id);

        // Toggle the status
        $category->status = $category->status == 1 ? 0 : 1;

        // Save the category
        $category->save();

        // Return a response
        return response()->json(['message' => 'Category status updated successfully'], 200);
    }


    public function categorySearch(Request $request)
    {
        $search = $request->input('q');
        $select2Json = [];

        $categories = Category::where('name', 'like', '%' . $search . '%')
            ->where('status', 1)
            ->get();

        foreach ($categories as $category) {

            $select2Json[] = array(
                'id' => $category->id,
                'text' => $category->name,
            );
        }

        return response()->json($select2Json);
    }

}
