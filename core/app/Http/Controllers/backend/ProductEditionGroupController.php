<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductEditionGroup;
use App\Models\ProductEditionGroupProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ProductEditionGroupController extends Controller
{
    public function index()
    {
        return view('backend.modules.edition_linking.index');
    }

    public function ajaxIndex(Request $request)
    {
        $columns = ['id'];

        $draw = $request->draw;
        $row = $request->start;
        $rowPerPage = $request->length;
        $columnIndex = $request->order[0]['column'] ?? 0;
        $columnName = $columns[$columnIndex] ?? $columns[0];
        $columnSortOrder = $request->order[0]['dir'] ?? 'desc';
        $searchValue = $request->search['value'] ?? '';

        $query = ProductEditionGroup::with(['mainProduct', 'groupProducts'])->orderByDesc('created_at');

        if ($searchValue !== '') {
            $query->where(function ($builder) use ($searchValue) {
                $builder->where('title', 'like', '%' . $searchValue . '%')
                    ->orWhereHas('mainProduct', function ($productQuery) use ($searchValue) {
                        $productQuery->where('bangla_name', 'like', '%' . $searchValue . '%')
                            ->orWhere('english_name', 'like', '%' . $searchValue . '%')
                            ->orWhere('product_code', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        $totalRecords = ProductEditionGroup::count();
        $totalDisplayRecords = $query->count();

        $groups = $query->orderBy($columnName, $columnSortOrder)
            ->skip($row)
            ->take($rowPerPage)
            ->get();

        $allData = [];

        foreach ($groups as $key => $group) {
            $linkedCount = max($group->groupProducts->count() - 1, 0);

            $data = [];
            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $group->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $key + 1;
            $data[] = e($group->title ?? optional($group->mainProduct)->bangla_name ?? 'Untitled Group');
            $data[] = e(optional($group->mainProduct)->bangla_name ?? '-');
            $data[] = e(optional($group->mainProduct)->edition ?? '-');
            $data[] = e($linkedCount);
            $data[] = '<span class="badge changeStatus ' . ($group->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '" style="cursor:pointer;" data-group-id="' . $group->id . '">' . ($group->status == 1 ? 'Active' : 'Inactive') . '</span>';
            $data[] = '<div class="action-table-data">
    <div class="edit-delete-action">
        <a class="btn btn-info me-2 p-2" href="' . route('edition-linking.edit', $group->id) . '">
            <i class="fa fa-edit text-white"></i>
        </a>
        <a class="btn btn-danger delete-btn p-2" href="' . route('edition-linking.destroy', $group->id) . '">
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
        return view('backend.modules.edition_linking.create');
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'title' => 'nullable|string|max:191',
            'main_product_id' => 'required|exists:products,id',
            'status' => 'nullable|in:0,1',
            'notes' => 'nullable|string',
            'product_id' => 'nullable|array',
            'product_id.*' => 'required|exists:products,id',
            'sort_order' => 'nullable|array',
            'sort_order.*' => 'required|integer|min:1',
        ]);

        $linkedMembers = $this->normalizeLinkedMembers($request, (int) $validatedData['main_product_id']);
        $this->validateEditionGroupMembers((int) $validatedData['main_product_id'], $linkedMembers);

        $mainProduct = Product::findOrFail($validatedData['main_product_id']);

        DB::transaction(function () use ($validatedData, $linkedMembers, $mainProduct) {
            $group = new ProductEditionGroup();
            $group->title = ($validatedData['title'] ?? null) ?: $mainProduct->bangla_name;
            $group->main_product_id = $mainProduct->id;
            $group->status = $validatedData['status'] ?? 1;
            $group->notes = $validatedData['notes'] ?? null;
            $group->save();

            $this->syncGroupMembers($group, $mainProduct->id, $linkedMembers);
        });

        return response()->json(['message' => 'Edition linking group created successfully'], 200);
    }

    public function edit($id)
    {
        $group = ProductEditionGroup::with(['mainProduct.editionRelation', 'groupProducts.product.editionRelation'])->findOrFail($id);
        $linkedMembers = $group->groupProducts->where('product_id', '!=', $group->main_product_id)->values();

        return view('backend.modules.edition_linking.edit', compact('group', 'linkedMembers'));
    }

    public function update(Request $request, $id)
    {
        $group = ProductEditionGroup::with('groupProducts')->findOrFail($id);

        $validatedData = $request->validate([
            'title' => 'nullable|string|max:191',
            'main_product_id' => 'required|exists:products,id',
            'status' => 'nullable|in:0,1',
            'notes' => 'nullable|string',
            'product_id' => 'nullable|array',
            'product_id.*' => 'required|exists:products,id',
            'sort_order' => 'nullable|array',
            'sort_order.*' => 'required|integer|min:1',
        ]);

        $linkedMembers = $this->normalizeLinkedMembers($request, (int) $validatedData['main_product_id']);
        $this->validateEditionGroupMembers((int) $validatedData['main_product_id'], $linkedMembers, $group->id);

        $mainProduct = Product::findOrFail($validatedData['main_product_id']);

        DB::transaction(function () use ($group, $validatedData, $linkedMembers, $mainProduct) {
            $group->title = ($validatedData['title'] ?? null) ?: $mainProduct->bangla_name;
            $group->main_product_id = $mainProduct->id;
            $group->status = $validatedData['status'] ?? 1;
            $group->notes = $validatedData['notes'] ?? null;
            $group->save();

            $group->groupProducts()->delete();
            $this->syncGroupMembers($group, $mainProduct->id, $linkedMembers);
        });

        return response()->json(['message' => 'Edition linking group updated successfully'], 200);
    }

    public function destroy($id)
    {
        $group = ProductEditionGroup::findOrFail($id);
        $group->groupProducts()->delete();
        $group->forceDelete();

        return response()->json(['message' => 'Edition linking group deleted successfully', 'success' => true], 200);
    }

    public function destroyAll(Request $request)
    {
        $token = base64_decode($request->get('token'));
        $ids = json_decode($token);

        foreach ($ids as $id) {
            $group = ProductEditionGroup::find($id);

            if ($group) {
                $group->groupProducts()->delete();
                $group->forceDelete();
            }
        }

        return back()->with('message', 'Successfully Deleted.');
    }

    public function updateStatus(Request $request)
    {
        $group = ProductEditionGroup::findOrFail($request->id);
        $group->status = $group->status == 1 ? 0 : 1;
        $group->save();

        return response()->json(['message' => 'Edition linking status updated successfully'], 200);
    }

    public function searchProducts(Request $request)
    {
        $search = $request->input('q', '');
        $excludeIds = collect($request->input('exclude_ids', []))
            ->filter(function ($value) {
                return $value !== null && $value !== '';
            })
            ->map(function ($value) {
                return (int) $value;
            })
            ->filter(function ($value) {
                return $value > 0;
            })
            ->unique()
            ->values();

        $products = Product::where('status', 1)
            ->where(function ($query) use ($search) {
                $query->where('bangla_name', 'like', '%' . $search . '%')
                    ->orWhere('english_name', 'like', '%' . $search . '%')
                    ->orWhere('product_code', 'like', '%' . $search . '%')
                    ->orWhere('edition', 'like', '%' . $search . '%');
            })
            ->when($excludeIds->isNotEmpty(), function ($query) use ($excludeIds) {
                $query->whereNotIn('id', $excludeIds->all());
            })
            ->orderBy('bangla_name')
            ->limit(30)
            ->get();

        $results = $products->map(function ($product) {
            $editionLabel = $product->edition ? ' | ' . $product->edition : '';
            $codeLabel = $product->product_code ? ' | ' . $product->product_code : '';

            return [
                'id' => $product->id,
                'text' => $product->bangla_name . $editionLabel . $codeLabel,
            ];
        })->values();

        return response()->json($results);
    }

    public function productDetails(Request $request)
    {
        $productId = $request->input('productId');
        $product = Product::find($productId);

        if (!$product) {
            return response()->json([], 404);
        }

        return response()->json([
            'id' => $product->id,
            'name' => $product->bangla_name,
            'edition' => $product->edition,
            'product_code' => $product->product_code,
        ]);
    }

    private function normalizeLinkedMembers(Request $request, ?int $mainProductId = null): Collection
    {
        $productIds = $request->input('product_id', []);
        $sortOrders = $request->input('sort_order', []);
        $linkedMembers = collect();

        foreach ($productIds as $index => $productId) {
            if ($productId === null || $productId === '') {
                continue;
            }

            $normalizedProductId = (int) $productId;

            if ($mainProductId && $normalizedProductId === $mainProductId) {
                Log::info('Edition linking ignored duplicate main product from linked payload.', [
                    'main_product_id' => $mainProductId,
                    'raw_product_id' => $productId,
                    'raw_index' => $index,
                ]);
                continue;
            }

            if (!isset($sortOrders[$index])) {
                throw ValidationException::withMessages([
                    'sort_order' => 'Every linked edition requires a sort order.',
                ]);
            }

            $linkedMembers->push([
                'product_id' => $normalizedProductId,
                'sort_order' => isset($sortOrders[$index]) ? (int) $sortOrders[$index] : null,
            ]);
        }

        return $linkedMembers->values();
    }

    private function validateEditionGroupMembers(int $mainProductId, Collection $linkedMembers, ?int $groupId = null): void
    {
        $linkedProductIds = $linkedMembers->pluck('product_id');
        $sortOrders = $linkedMembers->pluck('sort_order');
        $allProductIds = $linkedProductIds->prepend($mainProductId)->values();

        if ($linkedProductIds->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'product_id' => 'The same linked product cannot be added more than once.',
            ]);
        }

        if ($sortOrders->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'sort_order' => 'Linked product sort order must be unique within the same group.',
            ]);
        }

        $conflictQuery = ProductEditionGroupProduct::whereIn('product_id', $allProductIds);

        if ($groupId) {
            $conflictQuery->where('product_edition_group_id', '!=', $groupId);
        }

        $conflictingProductIds = $conflictQuery->pluck('product_id');

        if ($conflictingProductIds->isNotEmpty()) {
            $conflictNames = Product::whereIn('id', $conflictingProductIds)
                ->pluck('bangla_name')
                ->implode(', ');

            throw ValidationException::withMessages([
                'product_id' => 'These products are already linked in another edition group: ' . $conflictNames,
            ]);
        }
    }

    private function syncGroupMembers(ProductEditionGroup $group, int $mainProductId, Collection $linkedMembers): void
    {
        ProductEditionGroupProduct::create([
            'product_edition_group_id' => $group->id,
            'product_id' => $mainProductId,
            'sort_order' => 0,
        ]);

        foreach ($linkedMembers as $member) {
            ProductEditionGroupProduct::create([
                'product_edition_group_id' => $group->id,
                'product_id' => $member['product_id'],
                'sort_order' => $member['sort_order'],
            ]);
        }
    }
}
