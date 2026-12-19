<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ChildCategory;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChildCategoryController extends Controller
{
    public function index()
    {
        return view('backend.modules.childcategory.index');
    }

    public function ajaxIndex(Request $request)
    {
        $columns = ['id'];

        $draw = $request->draw;
        $row = $request->start;
        $rowperpage = $request->length;
        $columnIndex = $request->order[0]['column'];
        $columnName = !empty($columns[$columnIndex]) ? $columns[$columnIndex] : $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue = $request->search['value'];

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

        $records = $query->orderBy($columnName, $columnSortOrder)
            ->skip($row)
            ->take($rowperpage)
            ->get();

        $allData = [];

        foreach ($records as $key => $childCategory) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $childCategory->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';

            $data[] = ++$key;
            $data[] = e(optional($childCategory->category)->name ?? '-');
            $data[] = e(optional($childCategory->subcategory)->name ?? '-');

            $data[] = '<div class="productimgname">
    <a href="javascript:void(0);" class="product-img stock-img">
        <img src="' . image($childCategory->icon) . '" alt="icon">
    </a>
    <a href="javascript:void(0);">' . e($childCategory->name) . '</a>
</div>';

            $data[] = '<td>
            <a class="product-img">
            <img src="' . image($childCategory->cover_image) . '" alt="cover_image" style="height: 50px!important;">
            </a>
            </td>';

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
        $request->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')],
            'subcategory_id' => ['required', Rule::exists('subcategories', 'id')],
            'name' => 'required|string|max:191',
            'slug' => 'required|string|max:191|unique:child_categories,slug',
            'icon' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'meta_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'status' => 'nullable|in:0,1',
            'description' => 'nullable',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable',
        ]);

        $childCategory = new ChildCategory();
        $childCategory->category_id = $request->category_id;
        $childCategory->subcategory_id = $request->subcategory_id;
        $childCategory->name = $request->name;
        $childCategory->slug = $request->slug;
        $childCategory->description = $request->description;
        $childCategory->status = $request->status ?? 1;
        $childCategory->icon = uploadImage($request->file('icon'), 'childcategory/icons');
        $childCategory->cover_image = $request->hasFile('cover_image')
            ? uploadImage($request->file('cover_image'), 'childcategory/cover_images')
            : null;
        $childCategory->meta_title = $request->meta_title;
        $childCategory->meta_description = $request->meta_description;
        $childCategory->meta_image = $request->hasFile('meta_image')
            ? uploadImage($request->file('meta_image'), 'childcategory/meta_images')
            : null;
        $childCategory->save();

        return response()->json(['message' => 'Child category added successfully'], 200);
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
        $request->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')],
            'subcategory_id' => ['required', Rule::exists('subcategories', 'id')],
            'name' => 'required|string|max:191',
            'slug' => [
                'required',
                'string',
                'max:191',
                Rule::unique('child_categories', 'slug')->ignore($id),
            ],
            'icon' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'meta_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'status' => 'nullable|in:0,1',
            'description' => 'nullable',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable',
        ]);

        $childCategory = ChildCategory::findOrFail($id);

        $previousIcon = $childCategory->icon;
        $previousCoverImage = $childCategory->cover_image;
        $previousMetaImage = $childCategory->meta_image;

        if ($request->hasFile('icon')) {
            $childCategory->icon = uploadImage($request->file('icon'), 'childcategory/icons');

            if ($previousIcon && file_exists($previousIcon)) {
                unlink($previousIcon);
            }
        }

        if ($request->hasFile('cover_image')) {
            $childCategory->cover_image = uploadImage($request->file('cover_image'), 'childcategory/cover_images');

            if ($previousCoverImage && file_exists($previousCoverImage)) {
                unlink($previousCoverImage);
            }
        }

        if ($request->hasFile('meta_image')) {
            $childCategory->meta_image = uploadImage($request->file('meta_image'), 'childcategory/meta_images');

            if ($previousMetaImage && file_exists($previousMetaImage)) {
                unlink($previousMetaImage);
            }
        }

        $childCategory->category_id = $request->category_id;
        $childCategory->subcategory_id = $request->subcategory_id;
        $childCategory->name = $request->name;
        $childCategory->slug = $request->slug;
        $childCategory->description = $request->description;
        $childCategory->status = $request->status ?? 1;
        $childCategory->meta_title = $request->meta_title;
        $childCategory->meta_description = $request->meta_description;
        $childCategory->save();

        return response()->json(['message' => 'Child category updated successfully'], 200);
    }

    public function destroy($id)
    {
        $childCategory = ChildCategory::findOrFail($id);

        $iconPath = $childCategory->icon;
        $coverImagePath = $childCategory->cover_image;
        $metaImagePath = $childCategory->meta_image;

        $childCategory->delete();

        if ($iconPath && file_exists($iconPath)) {
            unlink($iconPath);
        }

        if ($coverImagePath && file_exists($coverImagePath)) {
            unlink($coverImagePath);
        }

        if ($metaImagePath && file_exists($metaImagePath)) {
            unlink($metaImagePath);
        }

        return response()->json(['message' => 'Child category deleted successfully', 'success' => true], 200);
    }

    public function destroyAll(Request $request)
    {
        $token = base64_decode($request->get('token'));
        $ids = json_decode($token);

        foreach ($ids as $id) {
            $childCategory = ChildCategory::find($id);

            if ($childCategory) {
                $iconPath = $childCategory->icon;
                $coverImagePath = $childCategory->cover_image;
                $metaImagePath = $childCategory->meta_image;

                $childCategory->delete();

                if ($iconPath && file_exists($iconPath)) {
                    unlink($iconPath);
                }

                if ($coverImagePath && file_exists($coverImagePath)) {
                    unlink($coverImagePath);
                }

                if ($metaImagePath && file_exists($metaImagePath)) {
                    unlink($metaImagePath);
                }
            }
        }

        return back()->with('success', 'Successfully Deleted.');
    }

    public function updateStatus(Request $request)
    {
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
