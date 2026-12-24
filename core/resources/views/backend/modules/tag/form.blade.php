@extends('backend.layouts.master')

@section('meta')
    <title>{{ isset($tag) ? 'Edit Tag' : 'Create Tag' }} - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Tag Management</h4>
                <h6>{{ isset($tag) ? 'Edit tag' : 'Create new tag' }}</h6>
            </div>
        </div>
        <div class="page-btn">
            <a href="{{ route('tags.index') }}" class="btn btn-secondary"><i data-feather="arrow-left" class="me-2"></i>Back to Tags</a>
        </div>
    </div>

    <form id="tag-form" method="post" action="{{ isset($tag) ? route('tags.update', $tag->id) : route('tags.store') }}">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6 mb-3">
                        <label class="form-label" for="tag-name">Name <span class="text-danger">*</span></label>
                        <input class="form-control" id="tag-name" name="name" maxlength="191" value="{{ old('name', $tag->name ?? '') }}" required>
                    </div>
                </div>
            </div>
        </div>
        <div class="btn-addproduct mb-4">
            <button type="submit" class="btn btn-submit">Save Tag</button>
        </div>
    </form>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            $('#tag-form').on('submit', function (event) {
                event.preventDefault();
                var $form = $(this);
                var $submit = $form.find('[type="submit"]').prop('disabled', true);

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        Swal.fire({ icon: 'success', text: response.message }).then(function () {
                            window.location.href = '{{ route('tags.index') }}';
                        });
                    },
                    error: function (xhr) {
                        var response = xhr.responseJSON || {};
                        var message = response.errors ? Object.values(response.errors).flat().join('\n') : response.message;
                        Swal.fire({ icon: 'error', text: message || 'Unable to save the tag.' });
                    },
                    complete: function () {
                        $submit.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endsection
