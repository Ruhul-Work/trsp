<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Representative;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RepresentativeService
{
    public function resolveForOrder($id, ?Order $order = null): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }
        Validator::make(['representative_id' => $id], ['representative_id' => 'required|integer|min:1'])->validate();
        $representative = Representative::whereKey($id)->lockForUpdate()->first();
        if (!$representative || ((int) $representative->status !== 1 && (int) $order?->representative_id !== (int) $id)) {
            throw ValidationException::withMessages(['representative_id' => 'Select an active Representative. Reload if the list has changed.']);
        }
        return (int) $representative->id;
    }

    public function delete(array $ids): void
    {
        Validator::make(['ids' => $ids], ['ids' => 'required|array|min:1', 'ids.*' => 'required|integer|min:1'])->validate();
        $ids = array_values(array_unique(array_map('intval', $ids)));
        DB::transaction(function () use ($ids) {
            $representatives = Representative::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($representatives->count() !== count($ids)) {
                throw ValidationException::withMessages(['representative' => 'A selected Representative no longer exists. Reload the list.']);
            }
            if (Order::withTrashed()->whereIn('representative_id', $ids)->exists()) {
                throw ValidationException::withMessages(['representative' => 'A Representative used by an order cannot be deleted. Deactivate it instead.']);
            }
            foreach ($representatives as $representative) {
                $representative->delete();
            }
        }, 3);
    }
}
