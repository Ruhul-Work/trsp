<?php

namespace App\Http\Controllers\backend\Setting;

use App\Http\Controllers\Controller;
use App\Models\OrderStatus;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    public function index()
    {
        return view('backend.modules.order_status.index');
    }

    public function ajaxIndex(Request $request)
    {
        $query = OrderStatus::with('user')->orderBy('id');
        $total = $query->count();
        $search = $request->input('search.value');
        if ($search !== null && $search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $filtered = $query->count();
        $start = max(0, (int) $request->start);
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $rows = [];
        foreach ($query->skip($start)->take($length)->get() as $key => $status) {
            $rows[] = [
                $status->id,
                $start + $key + 1,
                e($status->name),
                '<span class="badge badge-linesuccess">Active</span>',
                e($status->user?->name ?? ''),
            ];
        }
        return response()->json([
            'draw' => (int) $request->draw,
            'iTotalRecords' => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $rows,
        ]);
    }

    private function fixedStatuses()
    {
        return response()->json([
            'message' => 'Order workflow statuses are fixed.',
            'errors' => ['status' => ['Order workflow statuses cannot be added, renamed, disabled or deleted.']],
        ], 422);
    }

    public function create()
    {
        return $this->fixedStatuses();
    }

    public function store(Request $request)
    {
        return $this->fixedStatuses();
    }

    public function edit(Request $request)
    {
        return $this->fixedStatuses();
    }

    public function editStore(Request $request)
    {
        return $this->fixedStatuses();
    }

    public function updateStatus(Request $request)
    {
        return $this->fixedStatuses();
    }

    public function destroyAll(Request $request)
    {
        return $this->fixedStatuses();
    }

    public function destroy(Request $request, $id)
    {
        return $this->fixedStatuses();
    }
}
