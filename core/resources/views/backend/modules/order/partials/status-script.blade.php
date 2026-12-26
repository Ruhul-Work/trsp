$(document).on('click', '.orderStatusChange', function (event) {
    event.preventDefault();
    var url = $(this).attr('href');
    var singleId = $(this).data('order-id');
    var orderIds = singleId ? btoa(JSON.stringify([singleId])) : get_checked();
    if (!singleId && $('tbody tr .checked-row:checked').length === 0) {
        Swal.fire('Select orders', 'Select at least one order first.', 'warning');
        return;
    }

    Swal.fire({
        title: 'Update Order Status',
        html: '<div id="order-status-fields" class="text-start"></div>',
        showCancelButton: true,
        confirmButtonText: 'Update',
        showLoaderOnConfirm: true,
        didOpen: function () {
            var fields = $('#order-status-fields');
            fields.append('<label for="support-status" class="form-label">Status</label>');
            var statuses = $('<select id="support-status" class="form-select mb-3"></select>');
            // Only statuses the signed-in staff member may set; the server checks the same rule.
            var options = @json($orderStatuses
                ->filter(fn ($status) => \App\Services\OrderService::canMoveToStatus(auth()->user(), (int) $status->id))
                ->map(fn ($status) => ['id' => $status->id, 'name' => $status->name])->values());
            options.forEach(function (status) {
                statuses.append($('<option></option>').val(status.id).text(status.name));
            });
            fields.append(statuses);
            fields.append('<label for="support-reason" class="form-label">Reason (required for Cancelled / Hold)</label>');
            fields.append('<textarea id="support-reason" class="form-control mb-3" maxlength="2000" rows="3"></textarea>');
            var estimate = $('<div id="support-estimate-field" class="d-none"><label for="support-estimate" class="form-label">Estimated date (optional)</label></div>');
            var days = $('<select id="support-estimate" class="form-select"><option value="">Keep existing estimate</option></select>');
            for (var day = 1; day <= 10; day++) {
                days.append($('<option></option>').val(day).text(day + ' day(s) from today'));
            }
            estimate.append(days);
            fields.append(estimate);
            statuses.on('change', function () {
                estimate.toggleClass('d-none', Number(statuses.val()) !== {{ \App\Models\OrderStatus::CONFIRMED }});
            }).trigger('change');
        },
        preConfirm: function () {
            var statusId = Number($('#support-status').val());
            var reason = $('#support-reason').val().trim();
            if ([{{ \App\Models\OrderStatus::CANCELLED }}, {{ \App\Models\OrderStatus::HOLD }}].includes(statusId) && !reason) {
                Swal.showValidationMessage('Enter a reason for Cancelled or Hold.');
                return false;
            }
            return $.ajax({
                type: 'POST',
                url: url,
                data: {
                    status_id: statusId,
                    status_scheme: '{{ \App\Models\OrderStatus::SCHEME }}',
                    order_ids: orderIds,
                    reason: reason,
                    estimate_days: statusId === {{ \App\Models\OrderStatus::CONFIRMED }} ? $('#support-estimate').val() : ''
                }
            }).catch(function (error) {
                var response = error.responseJSON || {};
                var message = response.errors ? Object.values(response.errors)[0][0] : response.message;
                Swal.showValidationMessage(message || 'Unable to update the selected orders.');
                return false;
            });
        },
        allowOutsideClick: function () { return !Swal.isLoading(); }
    }).then(function (result) {
        if (result.isConfirmed && result.value) {
            if ($('.AjaxDataTable').length) {
                Swal.fire('Updated', result.value.message, 'success');
                $('.AjaxDataTable').DataTable().ajax.reload(null, false);
            } else {
                window.location.reload();
            }
        }
    });
});
