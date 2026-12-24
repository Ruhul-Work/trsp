<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TagController extends Controller
{
    public function index()
    {
        return view('backend.modules.tag.index');
    }

    public function ajaxIndex(Request $request)
    {
        $columns = [1 => 'id', 2 => 'name'];
        $column = $columns[(int) $request->input('order.0.column', 1)] ?? 'id';
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $start = max(0, (int) $request->input('start', 0));
        $length = max(1, min(100, (int) $request->input('length', 10)));
        $search = (string) $request->input('search.value', '');
        $query = Tag::withCount('products');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%');
            });
        }

        $filteredCount = $query->count();
        $tags = $query->orderBy($column, $direction)->skip($start)->take($length)->get();
        $rows = [];

        foreach ($tags as $index => $tag) {
            $rows[] = [
                '<label class="checkboxs"><input type="checkbox" class="checked-row" data-value="' . $tag->id . '"><span class="checkmarks"></span></label>',
                $start + $index + 1,
                e($tag->name),
                $tag->products_count,
                '<div class="edit-delete-action">
                    <a class="btn btn-info me-2 p-2" href="' . route('tags.edit', $tag->id) . '" aria-label="Edit tag"><i class="fa fa-edit text-white"></i></a>
                    <a class="btn btn-danger delete-btn p-2" href="' . route('tags.destroy', $tag->id) . '" aria-label="Delete tag"><i class="fa fa-trash text-white"></i></a>
                </div>',
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'iTotalRecords' => Tag::count(),
            'iTotalDisplayRecords' => $filteredCount,
            'aaData' => $rows,
        ]);
    }

    public function create()
    {
        return view('backend.modules.tag.form');
    }

    public function store(Request $request)
    {
        $request->merge(['name' => is_string($request->name) ? trim($request->name) : $request->name]);
        $data = $request->validate(['name' => 'required|string|max:191|unique:tags,name']);
        $tag = new Tag();
        $tag->name = $data['name'];
        $tag->save();

        return response()->json([
            'message' => 'Tag added successfully',
            'tag' => ['id' => $tag->id, 'text' => $tag->name],
        ]);
    }

    public function edit($id)
    {
        return view('backend.modules.tag.form', ['tag' => Tag::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $request->merge(['name' => is_string($request->name) ? trim($request->name) : $request->name]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191', Rule::unique('tags', 'name')->ignore($id)],
        ]);

        DB::transaction(function () use ($id, $data) {
            $tag = Tag::whereKey($id)->lockForUpdate()->firstOrFail();
            $tag->name = $data['name'];
            $tag->save();
        });

        return response()->json(['message' => 'Tag updated successfully']);
    }

    public function destroy($id)
    {
        Tag::findOrFail($id);
        $this->deleteTags([(int) $id]);

        return response()->json(['message' => 'Tag deleted successfully', 'success' => true]);
    }

    public function destroyAll(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $ids = json_decode(base64_decode($request->token, true) ?: '', true);
        $data = Validator::make(['ids' => $ids], [
            'ids' => 'required|array|max:1000',
            'ids.*' => 'required|integer|min:1|distinct',
        ])->validate();
        $this->deleteTags($data['ids']);

        return response()->json(['message' => 'Selected tags deleted successfully', 'success' => true]);
    }

    private function deleteTags(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            $tags = Tag::whereKey($ids)->orderBy('id')->lockForUpdate()->get();

            foreach ($tags as $tag) {
                if ($tag->products()->newPivotQuery()->exists() || $tag->blogs()->newPivotQuery()->exists()) {
                    throw ValidationException::withMessages([
                        'tag' => 'A tag used by products or blogs cannot be deleted.',
                    ]);
                }

                $tag->delete();
            }
        });
    }

    public function search(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:191', 'page' => 'nullable|integer|min:1']);
        $tags = Tag::query()
            ->when(($data['q'] ?? '') !== '', function ($query) use ($data) {
                $query->where('name', 'like', '%' . $data['q'] . '%');
            })
            ->orderBy('name')
            ->orderBy('id')
            ->simplePaginate(20);

        return response()->json([
            'results' => $tags->map(fn ($tag) => ['id' => $tag->id, 'text' => $tag->name])->values(),
            'pagination' => ['more' => $tags->hasMorePages()],
        ]);
    }
}
