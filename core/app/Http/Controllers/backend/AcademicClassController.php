<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicClassController extends Controller
{
    public function index()
    {
        return view('backend.modules.academic_class.index');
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

        $totalRecords = $totalDisplayRecords = 0;
        $allData = [];

        if ($searchValue == '') {
            $query = AcademicClass::query();

            $totalCount = $query->count();

            $records = $query->orderBy($columnName, $columnSortOrder)
                ->skip($row)
                ->take($rowperpage)
                ->get();

            $totalRecords = $totalDisplayRecords = !empty($totalCount) ? $totalCount : 0;
        } else {
            $query = AcademicClass::query();

            $totalRecords = $query->count();

            $query->where('name', 'like', '%' . $searchValue . '%')
                ->orWhere('short_name', 'like', '%' . $searchValue . '%')
                ->orWhere('description', 'like', '%' . $searchValue . '%');

            $records = $query->orderBy($columnName, $columnSortOrder)
                ->skip($row)
                ->take($rowperpage)
                ->get();

            $totalDisplayRecords = $query->count();
        }

        foreach ($records as $key => $academicClass) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $academicClass->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';

            $data[] = ++$key;
            $data[] = e($academicClass->name);
            $data[] = e($academicClass->short_name ?? '-');
            $data[] = e($academicClass->sort_order);
            $data[] = e($academicClass->description ?? '-');
            $data[] = '<span class="badge changeStatus ' . ($academicClass->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '" style="cursor:pointer;" data-academic-class-id="' . $academicClass->id . '">' . ($academicClass->status == 1 ? 'Active' : 'Inactive') . '</span>';

            $data[] = '<div class="action-table-data">
    <div class="edit-delete-action">
        <a class="btn btn-info me-2 p-2" href="' . route('academic-classes.edit', $academicClass->id) . '">
            <i class="fa fa-edit text-white"></i>
        </a>
        <a class="btn btn-danger delete-btn p-2" href="' . route('academic-classes.destroy', $academicClass->id) . '">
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
        return view('backend.modules.academic_class.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:academic_classes,name',
            'slug' => 'required|string|max:150|unique:academic_classes,slug',
            'short_name' => 'nullable|string|max:100',
            'description' => 'nullable',
            'status' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $academicClass = new AcademicClass();
        $academicClass->name = $request->name;
        $academicClass->slug = $request->slug;
        $academicClass->short_name = $request->short_name;
        $academicClass->description = $request->description;
        $academicClass->status = $request->status ?? 1;
        $academicClass->sort_order = $request->sort_order ?? 0;
        $academicClass->save();

        return response()->json(['message' => 'Academic class added successfully'], 200);
    }

    public function edit($id)
    {
        $academicClass = AcademicClass::findOrFail($id);

        return view('backend.modules.academic_class.edit', compact('academicClass'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('academic_classes', 'name')->ignore($id),
            ],
            'slug' => [
                'required',
                'string',
                'max:150',
                Rule::unique('academic_classes', 'slug')->ignore($id),
            ],
            'short_name' => 'nullable|string|max:100',
            'description' => 'nullable',
            'status' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $academicClass = AcademicClass::findOrFail($id);
        $academicClass->name = $request->name;
        $academicClass->slug = $request->slug;
        $academicClass->short_name = $request->short_name;
        $academicClass->description = $request->description;
        $academicClass->status = $request->status ?? 1;
        $academicClass->sort_order = $request->sort_order ?? 0;
        $academicClass->save();

        return response()->json(['message' => 'Academic class updated successfully'], 200);
    }

    public function destroy($id)
    {
        $academicClass = AcademicClass::findOrFail($id);
        $academicClass->delete();

        return response()->json(['message' => 'Academic class deleted successfully', 'success' => true], 200);
    }

    public function destroyAll(Request $request)
    {
        $token = base64_decode($request->get('token'));
        $ids = json_decode($token);

        foreach ($ids as $id) {
            $academicClass = AcademicClass::find($id);

            if ($academicClass) {
                $academicClass->delete();
            }
        }

        return back()->with('message', 'Successfully Deleted.');
    }

    public function updateStatus(Request $request)
    {
        $academicClass = AcademicClass::findOrFail($request->id);
        $academicClass->status = $academicClass->status == 1 ? 0 : 1;
        $academicClass->save();

        return response()->json(['message' => 'Academic class status updated successfully'], 200);
    }

    public function classSearch(Request $request)
    {
        $search = $request->input('q');
        $select2Json = [];

        $classes = AcademicClass::where('status', 1)
            ->where('name', 'like', '%' . $search . '%')
            ->get();

        foreach ($classes as $academicClass) {
            $select2Json[] = [
                'id' => $academicClass->id,
                'text' => $academicClass->name,
            ];
        }

        return response()->json($select2Json);
    }
}
