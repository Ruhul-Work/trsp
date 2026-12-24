<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Services\TaxonomyService;
use App\Models\Category;
use App\Models\ChildCategory;
use App\Models\Subcategory;
use Illuminate\Http\Request;

class ChildCategoryController extends Controller
{
    public function __construct(private TaxonomyService $taxonomy)
    {
    }

    public function index()
    {
        return view('backend.modules.childcategory.index');
    }

    public function ajaxIndex(Request $request)
    {
        $columns = ['id'];

        $draw = (int) $request->input('draw', 0);
        $row = max(0, (int) $request->input('start', 0));
        $rowperpage = (int) $request->input('length', 10);
        $columnIndex = (int) $request->input('order.0.column', 0);
        $columnName = !empty($columns[$columnIndex]) ? $columns[$columnIndex] : $columns[0];
        $columnSortOrder = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $searchValue = (string) $request->input('search.value', '');

        $query = ChildCategory::with(['category:id,name', 'subcategory:id,name']);

        if ($searchValue !== '') {
            $query->where(function ($childQuery) use ($searchValue) {
                $childQuery->where('name', 'like', '%' . $searchValue . '%')
                    ->orWhere('slug', 'like', '%' . $searchValue . '%')
                    ->orWhereHas('category', function ($categoryQuery) use ($searchValue) {
                        $categoryQuery->where('name', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('subcategory', function ($subcategoryQuery) use ($searchValue) {
                        $subcategoryQuery->where('name', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        $totalRecords = ChildCategory::count();
        $totalDisplayRecords = $query->count();

        $query->orderBy($columnName, $columnSortOrder);
        if ($rowperpage !== -1) {
            $query->skip($row)->take(max(1, min(5000, $rowperpage)));
        } else {
            $row = 0;
        }
        $records = $query->get();

        $allData = [];

        foreach ($records as $key => $childCategory) {
            $data = [];

            $data[] = '<label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $childCategory->id . '">
                <span class="checkmarks"></span>
            </label>';

            $data[] = $row + $key + 1;
            $data[] = e(optional($childCategory->category)->name ?? '-');
            $data[] = e(optional($childCategory->subcategory)->name ?? '-');

            $data[] = '<div class="productimgname">
    <a href="javascript:void(0);" class="product-img stock-img">
        <img src="' . e(image($childCategory->icon)) . '" alt="icon">
    </a>
    <a href="javascript:void(0);">' . e($childCategory->name) . '</a>
</div>';

            $data[] = '
            <a class="product-img">
            <img src="' . e(image($childCategory->cover_image)) . '" alt="cover_image" style="height: 50px!important;">
            </a>';

            $data[] = e($childCategory->description);
            $data[] = '<span class="badge changeStatus ' . ($childCategory->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '" style="cursor:pointer;" data-childcategory-id="' . $childCategory->id . '">' . ($childCategory->status == 1 ? 'Active' : 'Inactive') . '</span>';

            $data[] = '<div class="action-table-data">
    <div class="edit-delete-action">
         <a class="btn btn-info me-2 p-2" href="' . route('childcategories.edit', $childCategory->id) . '">
            <i class="fa fa-edit text-white"></i>
        </a>
         <a class="btn btn-danger delete-btn p-2" href="' . route('childcategories.destroy', $childCategory->id) . '">
            <i class="fa fa-trash text-white"></i>
        </a>
    </div>
</div>';

            $allData[] = $data;
        }

        return response()->json([
            'draw' => intval($draw),
            'iTotalRecords' => $totalRecords,
            'iTotalDisplayRecords' => $totalDisplayRecords,
            'aaData' => $allData,
        ]);
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('backend.modules.childcategory.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $this->taxonomy->save($request, 'childcategory');

        return response()->json(['message' => 'ChildCategory added successfully'], 200);
    }

    public function edit($id)
    {
        $childcategory = ChildCategory::findOrFail($id);
        $categories = Category::orderBy('name')->get();
        $subcategories = Subcategory::where('category_id', $childcategory->category_id)->orderBy('name')->get();

        return view('backend.modules.childcategory.edit', compact('childcategory', 'categories', 'subcategories'));
    }

    public function update(Request $request, $id)
    {
        $this->taxonomy->save($request, 'childcategory', (int) $id);

        return response()->json(['message' => 'ChildCategory updated successfully'], 200);
    }

    public function destroy($id)
    {
        ChildCategory::findOrFail($id);
        $this->taxonomy->deleteMany('childcategory', [(int) $id]);

        return response()->json(['message' => 'ChildCategory deleted successfully', 'success' => true]);
    }

    public function destroyAll(Request $request)
    {
        $this->taxonomy->deleteMany('childcategory', $this->taxonomy->bulkIds($request));

        return response()->json(['message' => 'Selected items deleted successfully', 'success' => true]);
    }

    public function updateStatus(Request $request)
    {
        $request->validate(['id' => 'required|integer|min:1']);
        $childCategory = ChildCategory::findOrFail($request->id);
        $childCategory->status = $childCategory->status == 1 ? 0 : 1;
        $childCategory->save();

        return response()->json(['message' => 'Child category status updated successfully'], 200);
    }

    public function fetchChildCategories(Request $request)
    {
        $categoryIds = $request->input('category_id', []);
        $subcategoryIds = $request->input('subcategory_id', []);

        if (!is_array($categoryIds)) {
            $categoryIds = array_filter(explode(',', (string) $categoryIds));
        }

        if (!is_array($subcategoryIds)) {
            $subcategoryIds = array_filter(explode(',', (string) $subcategoryIds));
        }

        if (empty($subcategoryIds)) {
            return response()->json([]);
        }

        $childCategories = ChildCategory::query()
            ->when(!empty($categoryIds), function ($query) use ($categoryIds) {
                $query->whereIn('category_id', $categoryIds);
            })
            ->when(!empty($subcategoryIds), function ($query) use ($subcategoryIds) {
                $query->whereIn('subcategory_id', $subcategoryIds);
            })
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $options = [];

        foreach ($childCategories as $childCategory) {
            $options[] = [
                'id' => $childCategory->id,
                'name' => $childCategory->name,
            ];
        }

        return response()->json($options);
    }
}
