@extends('backend.layouts.master')
@section('meta')
    <title>{{ $representative->exists ? 'Edit' : 'Add' }} Representative - {{ get_option('title') }}</title>
@endsection
@section('content')
    <div class="page-header">
        <div class="page-title">
            <h4>{{ $representative->exists ? 'Edit' : 'Add' }} Representative</h4>
            <h6>Representative contact details</h6>
        </div>
        <div class="page-btn"><a href="{{ route('representatives.index') }}" class="btn btn-secondary">Back to Representatives</a></div>
    </div>
    <form id="representativeForm" action="{{ $representative->exists ? route('representatives.update', $representative->id) : route('representatives.store') }}" method="POST">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required maxlength="150" value="{{ old('name', $representative->name) }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" required maxlength="30" value="{{ old('phone', $representative->phone) }}">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Address <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="3" required maxlength="1000">{{ old('address', $representative->address) }}</textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="1" @selected((int) old('status', $representative->status) === 1)>Active</option>
                            <option value="0" @selected((int) old('status', $representative->status) === 0)>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-submit">Save Representative</button>
    </form>
@endsection
@section('script')
    <script>
        $(document).ready(function() {
            $('#representativeForm').on('submit', function(event) {
                event.preventDefault();
                var form = this;
                var button = $(form).find('[type="submit"]');
                button.prop('disabled', true);
                $.ajax({
                    type: 'POST',
                    url: form.action,
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.fire('Success', response.message, 'success').then(function() {
                            window.location = '{{ route('representatives.index') }}';
                        });
                    },
                    error: function(xhr) {
                        var response = xhr.responseJSON || {};
                        var message = response.errors ? Object.values(response.errors)[0][0] : response.message;
                        Swal.fire('Error', message || 'Unable to save this Representative.', 'error');
                    },
                    complete: function() {
                        button.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endsection
