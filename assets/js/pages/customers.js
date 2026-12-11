/* =====================================================================
   Customers: list (server-side DataTable), add/edit form, status toggle
   ===================================================================== */
(function ($) {
    'use strict';

    /* ---------- List ---------- */
    var $table = $('#customersTable');
    if ($table.length) {
        var canEdit = $table.data('can-edit') === 1;
        var STATUS_BADGE = { active: 'success', inactive: 'secondary' };

        var dt = $table.DataTable({
            serverSide: true,
            processing: true,
            responsive: true,
            pageLength: 25,
            order: [[1, 'asc']],
            searchDelay: 400,
            language: {
                search: '', searchPlaceholder: 'Search name, code or mobile',
                emptyTable: 'No customers yet.', zeroRecords: 'No matching customers.'
            },
            ajax: {
                url: $table.data('source'),
                data: function (d) {
                    d.status = $('#filterStatus').val();
                    d.with_balance = $('#filterBalance').is(':checked') ? '1' : '';
                }
            },
            columns: [
                { data: 'customer_code', render: $.fn.dataTable.render.text() },
                {
                    data: 'name', responsivePriority: 1,
                    render: function (v, type, row) {
                        if (type !== 'display') { return v; }
                        return '<a href="' + App.url('customers/view/' + row.id) + '">' + App.escape(v) + '</a>';
                    }
                },
                { data: 'mobile', render: $.fn.dataTable.render.text(), responsivePriority: 2 },
                {
                    data: 'balance_formatted', className: 'text-right', responsivePriority: 3,
                    render: function (v, type, row) {
                        var cls = Number(row.current_balance) > 0 ? 'text-danger font-weight-bold' : '';
                        return '<span class="' + cls + '">' + App.escape(v) + '</span>';
                    }
                },
                {
                    data: 'status',
                    render: function (v) {
                        return '<span class="badge badge-' + (STATUS_BADGE[v] || 'light') + '">' +
                            App.escape(v.charAt(0).toUpperCase() + v.slice(1)) + '</span>';
                    }
                },
                { data: 'registered_at', render: $.fn.dataTable.render.text() },
                {
                    data: null, orderable: false, className: 'text-right text-nowrap', responsivePriority: 4,
                    render: function (v, type, row) {
                        var html = '<a class="btn btn-sm btn-light" title="View" href="' +
                            App.url('customers/view/' + row.id) + '"><i class="fas fa-eye"></i></a>';
                        if (canEdit) {
                            html += ' <a class="btn btn-sm btn-light" title="Edit" href="' +
                                App.url('customers/edit/' + row.id) + '"><i class="fas fa-edit"></i></a>';
                        }
                        return html;
                    }
                }
            ]
        });

        $('#filterStatus, #filterBalance').on('change', function () { dt.ajax.reload(); });
    }

    /* ---------- Add / edit form ---------- */
    var $form = $('#customerForm');
    if ($form.length) {
        $form.on('submit', function (ev) {
            ev.preventDefault();
            App.clearFieldErrors($form);
            App.post($form.attr('action'), $form.serialize(), $form.find('[type="submit"]'))
                .done(function (res) {
                    window.location.href = res.data.redirect;
                })
                .fail(function (res) {
                    if (res.handled) { return; }
                    if (res.errors && !$.isEmptyObject(res.errors)) {
                        App.showFieldErrors($form, res.errors);
                        $form.find('.is-invalid').first().trigger('focus');
                    } else {
                        App.error(res.message || 'Could not save the customer.');
                    }
                });
        });
    }

    /* ---------- Balance adjustment (admin) ---------- */
    var $adjust = $('#adjustForm');
    if ($adjust.length) {
        $('#adjustModal').on('shown.bs.modal', function () { $('#adjAmount').trigger('focus'); });
        $adjust.on('submit', function (ev) {
            ev.preventDefault();
            App.clearFieldErrors($adjust);
            var up = $adjust.find('[name="direction"]:checked').val() === 'debit';
            var amount = App.toPaisa($('#adjAmount').val());
            var label = amount ? App.formatPaisa(amount) : 'this amount';
            App.confirm((up ? 'Increase' : 'Decrease') + ' the balance by ' + label + '?',
                'This is saved permanently in the ledger.', 'Save adjustment')
                .then(function (ok) {
                    if (!ok) { return; }
                    App.post($adjust.attr('action'), $adjust.serialize(), $adjust.find('[type="submit"]'))
                        .done(function () { window.location.reload(); })
                        .fail(function (res) {
                            if (res.handled) { return; }
                            if (res.errors && !$.isEmptyObject(res.errors)) {
                                App.showFieldErrors($adjust, res.errors);
                            } else {
                                App.error(res.message || 'Could not save the adjustment.');
                            }
                        });
                });
        });
    }

    /* ---------- Reverse a balance adjustment (admin) ---------- */
    $(document).on('click', '.js-reverse-adjustment', function () {
        var $btn = $(this);
        var effect = $btn.data('increase') == 1
            ? 'The balance will go down by ' : 'The balance will go up by ';
        Swal.fire({
            icon: 'warning',
            title: 'Reverse adjustment ' + $btn.data('ref') + '?',
            html: App.escape(effect + $btn.data('amount')) + '.<br>This cannot be undone.',
            input: 'text',
            inputPlaceholder: 'Reason (required)',
            inputAttributes: { maxlength: 200 },
            showCancelButton: true,
            confirmButtonText: 'Reverse adjustment',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true,
            showLoaderOnConfirm: true,
            preConfirm: function (reason) {
                if (!$.trim(reason)) {
                    Swal.showValidationMessage('Please give a reason.');
                    return false;
                }
                return App.post('customers/reverse_adjustment/' + $btn.data('customer') + '/' + $btn.data('id'), { reason: reason })
                    .then(function (res) { return res; }, function (res) {
                        if (!res.handled) { Swal.showValidationMessage(res.message || 'Could not reverse the adjustment.'); }
                        return false;
                    });
            },
            allowOutsideClick: function () { return !Swal.isLoading(); }
        }).then(function (r) {
            if (r.isConfirmed && r.value) { window.location.reload(); }
        });
    });

    /* ---------- Activate / deactivate ---------- */
    $(document).on('click', '.js-toggle-status', function () {
        var $btn = $(this);
        var deactivate = $btn.data('status') === 'active';
        App.confirm(
            (deactivate ? 'Deactivate ' : 'Activate ') + $btn.data('name') + '?',
            deactivate ? 'Inactive customers cannot be chosen for new sales. Their ledger is kept.' : '',
            deactivate ? 'Deactivate' : 'Activate'
        ).then(function (ok) {
            if (!ok) { return; }
            App.post('customers/toggle_status/' + $btn.data('id'), {}, $btn)
                .done(function (res) {
                    App.toast(res.message);
                    setTimeout(function () { window.location.reload(); }, 600);
                })
                .fail(function (res) {
                    if (!res.handled) { App.error(res.message || 'Could not change the status.'); }
                });
        });
    });
})(jQuery);
