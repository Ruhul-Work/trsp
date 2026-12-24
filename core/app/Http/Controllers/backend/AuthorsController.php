<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Services\TaxonomyService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthorsController extends Controller
{
    public function __construct(private TaxonomyService $masters)
    {
    }

    public function index()
    {
        return view('backend.modules.author.index');
    }

    public function create()
    {
        return view('backend.modules.author.create');
    }

    public function store(Request $request)
    {
        $record = $this->masters->save($request, 'authors');
        return response()->json(['message' => 'Author created successfully', 'id' => $record->id], 201);
    }

    public function ajaxIndex(Request $request)
    {
        $request->validate(['search.value' => 'nullable|string|max:255']);
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $search = (string) $request->input('search.value', '');
        $query = Author::with('user')->withCount('products');
        $total = (clone $query)->count();
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $filtered = (clone $query)->count();
        $query->orderBy('id', $direction);
        if ($length !== -1) {
            $query->skip($start)->take(max(1, min(5000, $length)));
        } else {
            $start = 0;
        }
        $rows = [];
        foreach ($query->get() as $index => $record) {
            $name = '<div class="productimgname">
                <a class="product-img stock-img" href="' . e(route('author.single', ['slug' => $record->slug ?: $record->id])) . '">
                    <img src="' . e(image($record->icon)) . '" alt="">
                </a>
                <span>' . e($record->name) . '</span>
            </div>';
            $rows[] = [
                '<label class="checkboxs"><input type="checkbox" class="checked-row" data-value="' . $record->id . '"><span class="checkmarks"></span></label>',
                $start + $index + 1,
                $name,
                e(Str::limit(strip_tags($record->description ?? ''), 150)),
                '<a class="btn btn-outline-info btn-sm" href="' . route('products.index', ['author_id' => $record->id]) . '">Books (' . (int) $record->products_count . ')</a>',
                '<span class="badge changeStatus ' . ($record->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '" data-author-id="' . $record->id . '" style="cursor:pointer;">' . ($record->status == 1 ? 'Active' : 'Inactive') . '</span>',
                e($record->user?->name ?? '-'),
                '<div class="edit-delete-action">
                    <a class="btn btn-info me-2 p-2" href="' . route('authors.edit', ['id' => encrypt($record->id)]) . '" title="Edit author" aria-label="Edit author">
                        <i class="fa fa-edit text-white" aria-hidden="true"></i>
                    </a>
                    <a class="btn btn-danger delete-btn p-2" href="' . route('authors.destroy', ['id' => encrypt($record->id)]) . '" title="Delete author" aria-label="Delete author">
                        <i class="fa fa-trash text-white" aria-hidden="true"></i>
                    </a>
                </div>',
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'iTotalRecords' => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $rows,
        ]);
    }

    private function findEncrypted(string $id): Author
    {
        try {
            $decoded = decrypt($id);
        } catch (DecryptException $exception) {
            abort(404);
        }
        $decodedId = filter_var($decoded, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($decodedId === false, 404);

        return Author::findOrFail($decodedId);
    }

    public function edit($id)
    {
        return view('backend.modules.author.edit', ['authors' => $this->findEncrypted($id)]);
    }

    public function editStore(Request $request)
    {
        $data = $request->validate(['id' => 'required|integer|min:1']);
        $this->masters->save($request, 'authors', (int) $data['id']);
        return response()->json(['message' => 'Author updated successfully'], 201);
    }

    public function updateStatus(Request $request)
    {
        $data = $request->validate(['id' => 'required|integer|min:1']);
        DB::transaction(function () use ($data) {
            $record = Author::whereKey($data['id'])->lockForUpdate()->firstOrFail();
            $record->status = (int) $record->status === 1 ? 0 : 1;
            $record->save();
        });
        return response()->json(['message' => 'Author status updated successfully']);
    }

    public function destroyAll(Request $request)
    {
        $this->masters->deleteMany('authors', $this->masters->bulkIds($request));
        return response()->json(['message' => 'Selected authors deleted successfully', 'success' => true]);
    }

    public function destroy(Request $request, $id)
    {
        $record = $this->findEncrypted($id);
        $this->masters->deleteMany('authors', [$record->id]);
        return response()->json(['message' => 'Author deleted successfully', 'success' => true]);
    }

    public function authorSearch(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:255']);
        $records = Author::where('status', 1)
            ->where('name', 'like', '%' . $request->input('q', '') . '%')
            ->orderBy('name')->limit(50)->get(['id', 'name']);
        return response()->json($records->map(fn ($record) => ['id' => $record->id, 'text' => $record->name]));
    }
}
