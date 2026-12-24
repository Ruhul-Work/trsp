<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Services\TaxonomyService;
use App\Models\Subcategory;
use Illuminate\Http\Request;

class SubcategoryController extends Controller
{
    public function __construct(private TaxonomyService $taxonomy)
    {
    }

    public function   index(){


        return view ('backend.modules.subcategory.index');

    }

    public function ajaxIndex(Request $request)
    {
        $draw = (int) $request->input('draw', 0);
        $row = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $search = (string) $request->input('search.value', '');
        $query = Subcategory::with('category')->withCount('products');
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

        foreach ($records as $key => $subcategory) {


            $data = [];


            $data[] = '<label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="'.$subcategory->id . '">
                <span class="checkmarks"></span>
            </label>';

            $data[] = $row + $key + 1;

            $data[] = e($subcategory->category?->name ?? 'Missing category');


            $data[] = '<div class="productimgname">
    <a href="javascript:void(0);" class="product-img stock-img">
        <img src="' . e(image($subcategory->icon)) . '" alt="icon">
    </a>
    <a href="javascript:void(0);">' . e($subcategory->name) . '</a>
</div>';


            $data[] = '<a class="product-img" >
            <img src="' . e(image($subcategory->cover_image)) . '" alt="cover_image" style="height: 50px!important;">
            </a>';


            $data[] = e($subcategory->description);
            $data[] = '<a class="btn btn-outline-info btn-sm" href="'
                . route('products.index', ['subcategory_id' => $subcategory->id]) . '">Books ('
                . (int) $subcategory->products_count . ')</a>';
            $data[] = '<span class="badge changeStatus ' . ($subcategory->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . ' " style="cursor:pointer;" data-subcategory-id="' . $subcategory->id . '">' . ($subcategory->status == 1 ? 'Active' : 'Inactive') . '</span>';


            $data[] = '<div class="action-table-data">
    <div class="edit-delete-action">
         <a class="btn btn-info me-2 p-2"  href="' . route('subcategories.edit', $subcategory->id) . '">
            <i  class="fa fa-edit text-white"></i>
        </a>
         <a class="btn btn-danger delete-btn p-2 " href="' . route('subcategories.destroy', $subcategory->id) . '">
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

    public function   create(){

        return view ('backend.modules.subcategory.create');
    }

    public function store(Request $request)
    {
        $this->taxonomy->save($request, 'subcategory');

        return response()->json(['message' => 'Subcategory added successfully'], 200);
    }

    public function edit($id)
    {
        $subcategory = Subcategory::findOrFail($id);

        return view('backend.modules.subcategory.edit', [
            'subcategory' => $subcategory,
            'category' => $subcategory->category,
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->taxonomy->save($request, 'subcategory', (int) $id);

        return response()->json(['message' => 'Subcategory updated successfully'], 200);
    }

    public function destroy($id)
    {
        Subcategory::findOrFail($id);
        $this->taxonomy->deleteMany('subcategory', [(int) $id]);

        return response()->json(['message' => 'Subcategory deleted successfully', 'success' => true]);
    }

    public function destroyAll(Request $request)
    {
        $this->taxonomy->deleteMany('subcategory', $this->taxonomy->bulkIds($request));

        return response()->json(['message' => 'Selected items deleted successfully', 'success' => true]);
    }

    public function updateStatus(Request $request)
    {
        $request->validate(['id' => 'required|integer|min:1']);
        $id=$request->id;
        $subcategory = Subcategory::findOrFail($id);
        // Toggle the status
        $subcategory->status = $subcategory->status == 1 ? 0 : 1;
        $subcategory->save();
        // Return a response
        return response()->json(['message' => 'Subcategory status updated successfully'], 200);
    }




    public function fetchSubcategories(Request $request)
    {
        $categoryIds = $request->input('category_id', []);

        if (!is_array($categoryIds)) {
            $categoryIds = array_filter(explode(',', (string) $categoryIds));
        }

        if (empty($categoryIds)) {
            return response()->json([]);
        }

        $subcategories = Subcategory::query()
            ->when(!empty($categoryIds), function ($query) use ($categoryIds) {
                $query->whereIn('category_id', $categoryIds);
            })
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $options = [];

        foreach ($subcategories as $subcategory) {
            $options[] = [
                'id' => $subcategory->id,
                'name' => $subcategory->name
            ];
        }
        return response()->json($options);
    }





}
