<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Representative;
use App\Services\RepresentativeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepresentativeController extends Controller
{
    public function __construct(private RepresentativeService $representativeService)
    {
    }

    public function index()
    {
        return view('backend.modules.representative.index');
    }

    public function ajaxIndex(Request $request)
    {
        $request->validate([
            'search.value' => 'nullable|string|max:255',
            'start' => 'nullable|integer|min:0',
            'length' => 'nullable|integer|min:-1',
        ]);
        $columns = ['id', 'id', 'name', 'phone', 'address', 'id', 'status'];
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $query = Representative::withCount('orders');
        $total = Representative::count();
        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%');
            });
        }
        $filtered = $query->count();
        $column = $columns[(int) $request->input('order.0.column', 0)] ?? 'id';
        $direction = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($column, $direction)->orderBy('id');
        if ($length !== -1) {
            $query->skip($start)->take(max(1, $length));
        }
        $rows = [];
        foreach ($query->get() as $key => $representative) {
            $rows[] = [
                '<label class="checkboxs"><input type="checkbox" data-value="' . $representative->id . '"><span class="checkmarks"></span></label>',
                ($length === -1 ? 0 : $start) + $key + 1,
                e($representative->name),
                e($representative->phone),
                e($representative->address),
                '<a class="btn btn-light btn-sm" href="' . route('orders.index', ['representative_id' => $representative->id]) . '">' . $representative->orders_count . ' Orders</a>',
                '<span class="badge changeStatus ' . ($representative->status ? 'badge-linesuccess' : 'badge-linedanger') . '" data-representative-id="' . $representative->id . '">' . ($representative->status ? 'Active' : 'Inactive') . '</span>',
                '<div class="action-table-data"><div class="edit-delete-action">'
                    . '<a class="btn btn-info me-2 p-2" title="Edit" href="' . route('representatives.edit', $representative->id) . '"><i class="fa fa-edit text-white"></i></a>'
                    . '<a class="btn btn-danger delete-btn p-2" title="Delete" href="' . route('representatives.destroy', $representative->id) . '"><i class="fa fa-trash text-white"></i></a></div></div>',
            ];
        }
        return response()->json(['draw' => (int) $request->draw, 'iTotalRecords' => $total, 'iTotalDisplayRecords' => $filtered, 'aaData' => $rows]);
    }

    public function create()
    {
        return view('backend.modules.representative.form', ['representative' => new Representative(['status' => 1])]);
    }

    public function edit($id)
    {
        return view('backend.modules.representative.form', ['representative' => Representative::findOrFail($id)]);
    }

    private function validated(Request $request): array
    {
        foreach (['name', 'phone', 'address'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim($request->input($field))]);
            }
        }
        return $request->validate([
            'name' => 'required|string|max:150', 'phone' => 'required|string|max:30',
            'address' => 'required|string|max:1000', 'status' => 'required|in:0,1',
        ]);
    }

    private function save(Representative $representative, array $data): void
    {
        $representative->name = $data['name'];
        $representative->phone = $data['phone'];
        $representative->address = $data['address'];
        $representative->status = (int) $data['status'];
        $representative->save();
    }

    public function store(Request $request)
    {
        $this->save(new Representative(), $this->validated($request));
        return response()->json(['message' => 'Representative added successfully']);
    }

    public function update(Request $request, $id)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $id) {
            $this->save(Representative::whereKey($id)->lockForUpdate()->firstOrFail(), $data);
        });
        return response()->json(['message' => 'Representative updated successfully']);
    }

    public function updateStatus(Request $request)
    {
        $request->validate(['id' => 'required|integer|min:1']);
        DB::transaction(function () use ($request) {
            $representative = Representative::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $representative->status = $representative->status ? 0 : 1;
            $representative->save();
        });
        return response()->json(['message' => 'Representative status updated successfully']);
    }

    public function destroy($id)
    {
        $this->representativeService->delete([$id]);
        return response()->json(['message' => 'Representative deleted successfully', 'success' => true]);
    }

    public function destroyAll(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $ids = json_decode(base64_decode($request->token, true) ?: '', true);
        if (!is_array($ids)) {
            throw ValidationException::withMessages(['token' => 'Select valid Representatives.']);
        }
        $this->representativeService->delete($ids);
        return response()->json(['message' => 'Selected Representatives deleted successfully', 'success' => true]);
    }
}
