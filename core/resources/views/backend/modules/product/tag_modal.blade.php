@if (can_view(route('tags.store')))
    <div class="modal fade" id="add-product-tag" tabindex="-1" aria-labelledby="add-product-tag-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered custom-modal-two">
            <div class="modal-content">
                <div class="page-wrapper-new p-0">
                    <div class="content">
                        <div class="modal-header border-0 custom-modal-header">
                            <div class="page-title">
                                <h4 id="add-product-tag-title">Add New Tag</h4>
                            </div>
                            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body custom-modal-body">
                            <form id="create-product-tag" action="{{ route('tags.store') }}" method="post">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label" for="new-product-tag-name">Name <span class="text-danger">*</span></label>
                                    <input class="form-control" id="new-product-tag-name" name="name" maxlength="191" required>
                                </div>
                                <p class="text-danger" id="create-product-tag-error" role="alert"></p>
                                <div class="modal-footer-btn">
                                    <button type="button" class="btn btn-cancel me-2" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-submit">Save Tag</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
