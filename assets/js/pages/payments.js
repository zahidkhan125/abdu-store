/* =====================================================================
   Payments: list, receive payment form, receipt (reverse)
   ===================================================================== */
(function ($) {
    'use strict';

    /* ---------- List ---------- */
    var $table = $('#paymentsTable');
    if ($table.length) {
        var dt = $table.DataTable({
            serverSide: true,
            processing: true,
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']],
            searchDelay: 400,
            language: {
                search: '', searchPlaceholder: 'Search ref #, customer or reference',
                emptyTable: 'No payments in this period.', zeroRecords: 'No matching payments.'
            },
            ajax: {
                url: $table.data('source'),
                data: function (d) {
                    d.from = $('#filterFrom').val();
                    d.to = $('#filterTo').val();
                    d.method = $('#filterMethod').val();
                    d.status = $('#filterStatus').val();
                },
                dataSrc: function (json) {
                    $('#sumAmount').text(json.sum);
                    return json.data;
                }
            },
            createdRow: function (tr, row) {
                if (row.status === 'reversed') { $(tr).addClass('text-muted row-void'); }
            },
            columns: [
                {
                    data: 'reference_no', responsivePriority: 1,
                    render: function (v, type, row) {
                        return '<a href="' + App.url('payments/view/' + row.id) + '">' + App.escape(v) + '</a>';
                    }
                },
                { data: 'payment_date', render: $.fn.dataTable.render.text() },
                {
                    data: 'customer_name', responsivePriority: 2,
                    render: function (v, type, row) {
                        return '<a href="' + App.url('customers/view/' + row.customer_id) + '">' + App.escape(v) + '</a>';
                    }
                },
                { data: 'amount', className: 'text-right text-nowrap font-weight-bold', responsivePriority: 3, render: $.fn.dataTable.render.text() },
                {
                    data: 'method',
                    render: function (v, type, row) {
                        return App.escape(v) + (row.reference_text ? ' <small class="text-muted">' + App.escape(row.reference_text) + '</small>' : '');
                    }
                },
                {
                    data: 'status', orderable: false,
                    render: function (v) {
                        return v === 'reversed' ? '<span class="badge badge-dark">Reversed</span>' : '<span class="badge badge-success">Active</span>';
                    }
                }
            ]
        });

        $('#filterFrom, #filterTo, #filterMethod, #filterStatus').on('change', function () { dt.ajax.reload(); });
        $('#filterAllDates').on('click', function () {
            $('#filterFrom, #filterTo').val('');
            dt.ajax.reload();
        });
    }

    /* ---------- Receive payment ---------- */
    var $form = $('#paymentForm');
    if ($form.length) {
        var $amount = $('#amount');
        var balancePaisa = function () {
            var v = String($('#customerBalance').data('balance') || '0');
            var neg = v.charAt(0) === '-';
            var p = App.toPaisa(v.replace('-', '')) || 0;
            return neg ? -p : p;
        };

        var preview = function () {
            var amount = App.toPaisa($amount.val());
            if (!$('#customerId').val() || !amount) { $('#balancePreview').hide(); return; }
            var after = balancePaisa() - amount;
            $('#balanceAfter').text(App.formatPaisa(after));
            $('#advanceNote').toggleClass('d-none', after >= 0);
            $('#balancePreview').show();
        };

        var setCustomer = function (c) {
            $('#customerId').val(c ? c.id : '');
            $('#customerError').text('');
            $('#customerPicker').toggleClass('d-none', !!c);
            $('#customerChosen').toggleClass('d-none', !c);
            if (c) {
                $('#customerName').text(c.name);
                $('#customerMeta').text(c.customer_code + ' · ' + c.mobile + (c.status === 'inactive' ? ' · inactive' : ''));
                $('#customerBalance').data('balance', c.current_balance).text(c.balance_formatted);
                $('#btnFullBalance').toggleClass('d-none', !(parseFloat(c.current_balance) > 0));
                $amount.trigger('focus');
            } else {
                $('#customerSearch').val('').trigger('focus');
                $('#btnFullBalance').addClass('d-none');
            }
            preview();
        };

        App.autocomplete($('#customerSearch'), {
            source: $('#customerSearch').data('source') + '?all=1',
            empty: 'No customer found.',
            render: function (c) {
                var owes = parseFloat(c.current_balance) > 0;
                return '<div class="d-flex"><span class="mr-auto">' + App.escape(c.name) +
                    ' <small class="text-muted">' + App.escape(c.customer_code) + ' · ' + App.escape(c.mobile) +
                    (c.status === 'inactive' ? ' · inactive' : '') + '</small></span>' +
                    '<small class="' + (owes ? 'text-danger' : 'text-muted') + '">' + App.escape(c.balance_formatted) + '</small></div>';
            },
            select: setCustomer
        });
        $('#customerClear').on('click', function () { setCustomer(null); });
        $('#customerSearch').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
        $('#btnFullBalance').on('click', function () {
            $amount.val(App.money(balancePaisa() / 100).replace(/,/g, ''));
            preview();
        });
        $amount.on('input', preview);
        preview();

        var submit = function () {
            App.post($form.attr('action'), $form.serialize(), $('#savePayment'))
                .done(function (res) {
                    $('#savePayment').prop('disabled', true);
                    window.location.href = res.data.redirect;
                })
                .fail(function (res) {
                    if (res.handled) { return; }
                    var errors = $.extend({}, res.errors || {});
                    if (errors.customer_id) { $('#customerError').text(errors.customer_id); delete errors.customer_id; }
                    if (!$.isEmptyObject(errors)) {
                        App.showFieldErrors($form, errors);
                        $form.find('.is-invalid').first().trigger('focus');
                    }
                    if ($.isEmptyObject(res.errors || {})) {
                        App.error(res.message || 'Could not save the payment.');
                    }
                });
        };

        $form.on('submit', function (ev) {
            ev.preventDefault();
            App.clearFieldErrors($form);
            $('#customerError').text('');
            var amount = App.toPaisa($amount.val());
            if ($('#customerId').val() && amount && amount > balancePaisa()) {
                App.confirm('Amount is more than the balance',
                    'The extra ' + App.formatPaisa(amount - Math.max(0, balancePaisa())) +
                    ' will be kept as an advance for this customer. Continue?', 'Yes, save')
                    .then(function (ok) { if (ok) { submit(); } });
                return;
            }
            submit();
        });
    }

    /* ---------- Reverse ---------- */
    $(document).on('click', '.js-reverse-payment', function () {
        var $btn = $(this);
        Swal.fire({
            icon: 'warning',
            title: 'Reverse payment ' + $btn.data('ref') + '?',
            html: 'The customer will owe ' + App.escape($btn.data('amount')) + ' again.<br>This cannot be undone.',
            input: 'text',
            inputPlaceholder: 'Reason (required)',
            inputAttributes: { maxlength: 255 },
            showCancelButton: true,
            confirmButtonText: 'Reverse payment',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true,
            showLoaderOnConfirm: true,
            preConfirm: function (reason) {
                if (!$.trim(reason)) {
                    Swal.showValidationMessage('Please give a reason.');
                    return false;
                }
                return App.post('payments/reverse/' + $btn.data('id'), { reason: reason })
                    .then(function (res) { return res; }, function (res) {
                        if (!res.handled) { Swal.showValidationMessage(res.message || 'Could not reverse the payment.'); }
                        return false;
                    });
            },
            allowOutsideClick: function () { return !Swal.isLoading(); }
        }).then(function (r) {
            if (r.isConfirmed && r.value) {
                App.toast(r.value.message);
                setTimeout(function () { window.location.reload(); }, 600);
            }
        });
    });
})(jQuery);
