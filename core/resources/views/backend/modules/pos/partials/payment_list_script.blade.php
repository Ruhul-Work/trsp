{{--
    Adds a payment to the session payment list. Shared by POS create_order, POS edit_order and the
    order Transactions page. Include it inside a page <script> tag.
    The page passes payableAmount: the most the list should total for this order. When a payment would
    go over it, the server answers 409 and the operator is asked before the payment is added anyway.
--}}
        function AddPaymentToList($form, payableAmount, confirmOverpayment) {
            var formData = $form.serializeArray();
            formData.push({ name: 'payable_amount', value: payableAmount });

            if (confirmOverpayment) {
                formData.push({ name: 'confirm_overpayment', value: 1 });
            }

            $.ajax({
                type: 'POST',
                url: '{{ route('pos.method.store') }}',
                data: $.param(formData),
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.success
                    });
                    $('.summary').html(response.html);
                    $('#payment').modal('hide');
                },
                error: function(xhr) {
                    if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.overpayment) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Amount is more than due',
                            text: xhr.responseJSON.message,
                            showCancelButton: true,
                            confirmButtonText: 'Add anyway',
                            cancelButtonText: 'Change amount'
                        }).then(function(result) {
                            if (result.isConfirmed) {
                                AddPaymentToList($form, payableAmount, true);
                            }
                        });
                        return;
                    }

                    var message = 'An error occurred while submitting the form. Please try again.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors)[0][0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: message
                    });
                }
            });
        }

        // Reads a formatted amount such as "৳ 1,080.00" from the page.
        function ReadPageAmount(selector) {
            return parseFloat(String($(selector).first().text()).replace(/[^0-9.]/g, '')) || 0;
        }
