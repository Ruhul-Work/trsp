<script>
    $(document).ready(function () {
        $('#add-product-tag').on('shown.bs.modal', function () {
            $('#create-product-tag-error').text('');
            $('#new-product-tag-name').trigger('focus');
        });

        $('#create-product-tag').on('submit', function (event) {
            event.preventDefault();
            var form = this;
            var $submit = $(form).find('[type="submit"]').prop('disabled', true);
            $('#create-product-tag-error').text('');

            $.ajax({
                url: $(form).attr('action'),
                method: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                success: function (response) {
                    var tag = response.tag;
                    var $tags = $('#product-tags');
                    $tags.append(new Option(tag.text, tag.id, true, true)).trigger('change');
                    $('#product-tags-error').text('');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('add-product-tag')).hide();
                    form.reset();
                },
                error: function (xhr) {
                    var response = xhr.responseJSON || {};
                    var message = response.errors ? Object.values(response.errors).flat().join('\n') : response.message;
                    $('#create-product-tag-error').text(message || 'Unable to create the tag. Please try again.');
                },
                complete: function () {
                    $submit.prop('disabled', false);
                }
            });
        });

        $('#product-tags').select2({
            placeholder: 'Search and select tags',
            width: '100%',
            multiple: true,
            ajax: {
                url: '{{ route('tags.search') }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '', page: params.page || 1 };
                },
                processResults: function (response) {
                    $('#product-tags-error').text('');
                    return response;
                },
                error: function (xhr, status) {
                    if (status !== 'abort') {
                        $('#product-tags-error').text('Unable to load tags. Check your Tag search permission and try again.');
                    }
                }
            }
        });

        $('#add-specification').on('click', function () {
            var $row = $('#product-specifications .specification-row').first().clone();
            $row.find('input').val('');
            $('#product-specifications').append($row);
            $row.find('input').trigger('focus');
        });

        $('#product-specifications').on('click', '.remove-specification', function () {
            var $row = $(this).closest('.specification-row');

            if ($('#product-specifications .specification-row').length === 1) {
                $row.find('input').val('');
                return;
            }

            $row.remove();
        });

        var $previewUploader = $('#product-preview-pages');
        var $previewInput = $('#preview-pages-input');
        var $previewImages = $('#preview-pages-images');
        var $previewError = $('#preview-pages-error');
        var previewFiles = [];

        function renderPreviewPages() {
            var transfer = new DataTransfer();
            $previewImages.empty();

            previewFiles.forEach(function (item, index) {
                transfer.items.add(item.file);

                var $card = $('<div>', { class: 'uploaded-image' });
                $('<img>', { src: item.url, alt: item.file.name }).appendTo($card);
                var $remove = $('<button>', {
                    type: 'button',
                    class: 'delete-image',
                    'aria-label': 'Remove ' + item.file.name,
                    title: 'Remove image'
                });
                $('<i>', { class: 'fas fa-times', 'aria-hidden': 'true' }).appendTo($remove);

                $remove.on('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    URL.revokeObjectURL(item.url);
                    previewFiles.splice(index, 1);
                    $previewError.text('').prop('hidden', true);
                    renderPreviewPages();
                });

                $remove.appendTo($card);
                $card.appendTo($previewImages);
            });

            // Keep the submitted files identical to the visible previews, including after removal.
            $previewInput[0].files = transfer.files;
            $previewUploader.toggleClass('has-files', previewFiles.length > 0);
        }

        function addPreviewPages(files) {
            var incomingFiles = Array.from(files);
            var error = '';

            if (previewFiles.length + incomingFiles.length > 30) {
                error = 'You can select up to 30 preview images.';
            }

            incomingFiles.some(function (file) {
                if (error) {
                    return true;
                }

                if (!/\.(jpe?g|png|gif|webp)$/i.test(file.name)
                    || (file.type && !/^image\/(jpeg|png|gif|webp)$/i.test(file.type))) {
                    error = 'Choose JPEG, PNG, GIF or WebP images.';
                } else if (file.size > 2 * 1024 * 1024) {
                    error = 'Each preview image must be 2 MB or smaller.';
                }

                return error !== '';
            });

            if (!error) {
                incomingFiles.forEach(function (file) {
                    previewFiles.push({ file: file, url: URL.createObjectURL(file) });
                });
            }

            $previewError.text(error).prop('hidden', error === '');
            renderPreviewPages();
        }

        $('#add-preview-pages').on('click', function () {
            $previewInput.trigger('click');
        });

        $previewInput.on('change', function () {
            addPreviewPages(this.files);
        });

        $previewUploader.on('click', function (event) {
            if ($(event.target).closest('input, label, button, .uploaded-image').length === 0) {
                $previewInput.trigger('click');
            }
        });

        $previewUploader.on('keydown', function (event) {
            if (event.target === this && (event.key === 'Enter' || event.key === ' ')) {
                event.preventDefault();
                $previewInput.trigger('click');
            }
        });

        $previewUploader.on('dragenter dragover', function (event) {
            event.preventDefault();
            event.stopPropagation();
            $previewUploader.addClass('drag-over');
        });

        $previewUploader.on('dragleave', function (event) {
            if (!this.contains(event.relatedTarget)) {
                $previewUploader.removeClass('drag-over');
            }
        });

        $previewUploader.on('drop', function (event) {
            event.preventDefault();
            event.stopPropagation();
            $previewUploader.removeClass('drag-over');
            addPreviewPages(event.originalEvent.dataTransfer.files);
        });

        $previewUploader.closest('form').on('reset', function () {
            previewFiles.forEach(function (item) {
                URL.revokeObjectURL(item.url);
            });
            previewFiles = [];
            $previewError.text('').prop('hidden', true);
            renderPreviewPages();
        });
    });
</script>
