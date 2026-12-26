<div class="col-md-6">
    <div class="form-group">
        <label for="representative_id">Representative <small class="text-muted">(Optional)</small></label>
        <select name="representative_id" id="representative_id" class="form-control">
            <option value="">Select Representative</option>
            @foreach ($representatives as $representative)
                <option value="{{ $representative->id }}" @selected((string) old('representative_id', $order->representative_id ?? '') === (string) $representative->id)>
                    {{ $representative->name }} — {{ $representative->phone }}{{ $representative->status ? '' : ' (Inactive)' }}
                </option>
            @endforeach
        </select>
    </div>
</div>
