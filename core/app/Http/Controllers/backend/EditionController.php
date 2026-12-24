<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Edition;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EditionController extends Controller
{
    public function index()
    {
        return view('backend.modules.edition.index');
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

        $query = Edition::withCount('products');

        if ($searchValue !== '') {
            $query->where(function ($builder) use ($searchValue) {
                $builder->where('name', 'like', '%' . $searchValue . '%')
                    ->orWhere('slug', 'like', '%' . $searchValue . '%')
                    ->orWhere('description', 'like', '%' . $searchValue . '%');
            });
        }

        $totalRecords = Edition::count();
        $totalDisplayRecords = $query->count();

        $records = $query->orderBy($columnName, $columnSortOrder)
            ->skip($row)
            ->take($rowperpage)
            ->get();

        $allData = [];

        foreach ($records as $key => $edition) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $edition->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $key + 1;
            $data[] = e($edition->name);
            $data[] = e($edition->slug);
            $data[] = e($edition->sort_order);
            // Shortcut: opens the product list filtered to this edition.
            $data[] = '<a class="btn btn-light btn-sm" href="' . route('products.index', ['edition_id' => $edition->id]) . '" title="View products in this edition">
            <i class="fa fa-book me-1"></i>' . e($edition->products_count) . '
        </a>';
            $data[] = '<span class="badge changeStatus ' . ($edition->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '" style="cursor:pointer;" data-edition-id="' . $edition->id . '">' . ($edition->status == 1 ? 'Active' : 'Inactive') . '</span>';
            $data[] = '<div class="action-table-data">
    <div class="edit-delete-action">
        <a class="btn btn-info me-2 p-2" href="' . route('editions.edit', $edition->id) . '">
            <i class="fa fa-edit text-white"></i>
        </a>
        <a class="btn btn-danger delete-btn p-2" href="' . route('editions.destroy', $edition->id) . '">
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
        return view('backend.modules.edition.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150|unique:editions,name',
            'slug' => 'required|string|max:180|unique:editions,slug',
            'description' => 'nullable|string',
            'status' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $edition = new Edition();
        $edition->name = trim($request->name);
        $edition->slug = trim($request->slug);
        $edition->description = $request->description;
        $edition->status = $request->status ?? 1;
        $edition->sort_order = $request->sort_order ?? 0;
        $edition->save();

        return response()->json(['message' => 'Edition added successfully'], 200);
    }

    public function edit($id)
    {
        $edition = Edition::findOrFail($id);

        return view('backend.modules.edition.edit', compact('edition'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('editions', 'name')->ignore($id),
            ],
            'slug' => [
                'required',
                'string',
                'max:180',
                Rule::unique('editions', 'slug')->ignore($id),
            ],
            'description' => 'nullable|string',
            'status' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $edition = Edition::findOrFail($id);
        $edition->name = trim($request->name);
        $edition->slug = trim($request->slug);
        $edition->description = $request->description;
        $edition->status = $request->status ?? 1;
        $edition->sort_order = $request->sort_order ?? 0;
        $edition->save();

        return response()->json(['message' => 'Edition updated successfully'], 200);
    }

    public function destroy($id)
    {
        $edition = Edition::withCount('products')->findOrFail($id);

        if ($edition->products_count > 0) {
            return response()->json([
                'message' => 'This edition is already used in products, so it cannot be deleted now.',
                'success' => false,
            ], 422);
        }

        $edition->delete();

        return response()->json(['message' => 'Edition deleted successfully', 'success' => true], 200);
    }

    public function destroyAll(Request $request)
    {
        $token = base64_decode($request->get('token'));
        $ids = json_decode($token);

        foreach ($ids as $id) {
            $edition = Edition::withCount('products')->find($id);

            if ($edition && $edition->products_count == 0) {
                $edition->delete();
            }
        }

        return back()->with('message', 'Selected editions processed successfully.');
    }

    public function updateStatus(Request $request)
    {
        $edition = Edition::findOrFail($request->id);
        $edition->status = $edition->status == 1 ? 0 : 1;
        $edition->save();

        return response()->json(['message' => 'Edition status updated successfully'], 200);
    }

    public function search(Request $request)
    {
        $search = $request->input('q', '');
        $editions = Edition::where('status', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $select2Json = [];

        foreach ($editions as $edition) {
            $select2Json[] = [
                'id' => $edition->id,
                'text' => $edition->name,
            ];
        }

        return response()->json($select2Json);
    }

    public static function makeSlug(string $name): string
    {
        $slug = Str::slug($name);

        if ($slug !== '') {
            return $slug;
        }

        $slug = trim((string) preg_replace('/[^\pL\pN]+/u', '_', Str::lower($name)), '_');

        return $slug !== '' ? $slug : 'edition';
    }
}
