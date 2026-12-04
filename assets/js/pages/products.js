/* =====================================================================
   Products: list (server-side DataTable), add/edit form, stock
   adjustment, activate/deactivate, categories
   ===================================================================== */
(function ($) {
    'use strict';

    function failHandler($form, fallback) {
        return function (res) {
            if (res.handled) { return; }
            if ($form && res.errors && !$.isEmptyObject(res.errors)) {
                App.showFieldErrors($form, res.errors);
                $form.find('.is-invalid').first().trigger('focus');
            } else {
                App.error(res.message || fallback);
            }
        };
    }

    function badge(status) {
        var cls = status === 'active' ? 'success' : 'secondary';
        return '<span class="badge badge-' + cls + '">' + App.escape(status.charAt(0).toUpperCase() + status.slice(1)) + '</span>';
    }

    /* ---------- List ---------- */
    var $table = $('#productsTable');
    var dt = null;
    if ($table.length) {
        var canEdit  = $table.data('can-edit') === 1;
        var canStock = $table.data('can-stock') === 1;

        dt = $table.DataTable({
            serverSide: true,
            processing: true,
            responsive: true,
            pageLength: 25,
            order: [[0, 'asc']],
            searchDelay: 400,
            language: {
                search: '', searchPlaceholder: 'Search product name',
                emptyTable: 'No products yet.', zeroRecords: 'No matching products.'
            },
            ajax: {
                url: $table.data('source'),
                data: function (d) {
                    d.category_id = $('#filterCategory').val();
                    d.status = $('#filterStatus').val();
                    d.stock = $('#filterStock').val();
                }
            },
            columns: [
                { data: 'name', responsivePriority: 1, render: $.fn.dataTable.render.text() },
                {
                    data: 'category_name',
                    render: function (v) { return v ? App.escape(v) : '<span class="text-muted">-</span>'; }
                },
                { data: 'unit', render: $.fn.dataTable.render.text() },
                {
                    data: 'selling_price', className: 'text-right text-nowrap', responsivePriority: 2,
                    render: function (v) { return v ? App.escape(v) : '<span class="text-muted" title="Price is entered at the time of sale">-</span>'; }
                },
                {
                    data: 'stock_qty', className: 'text-right',
                    render: function (v, type, row) {
                        if (!row.track_stock) { return '<span class="text-muted" title="Stock not tracked">-</span>'; }
                        return '<span class="' + (row.out_of_stock ? 'text-danger font-weight-bold' : '') + '">' + App.escape(v) + '</span>';
                    }
                },
                { data: 'status', render: badge },
                {
                    data: null, orderable: false, className: 'text-right text-nowrap', responsivePriority: 3,
                    render: function (v, type, row) {
                        var html = '';
                        if (canStock && row.track_stock) {
                            html += '<button type="button" class="btn btn-sm btn-light js-stock" title="Adjust stock"' +
                                ' data-id="' + row.id + '" data-name="' + App.escape(row.name) + '"' +
                                ' data-stock="' + App.escape(row.stock_qty + ' ' + row.unit) + '"><i class="fas fa-dolly"></i></button> ';
                        }
                        if (canEdit) {
                            html += '<a class="btn btn-sm btn-light" title="Edit" href="' +
                                App.url('products/edit/' + row.id) + '"><i class="fas fa-edit"></i></a>';
                        }
                        return html;
                    }
                }
            ]
        });

        $('#filterCategory, #filterStatus, #filterStock').on('change', function () { dt.ajax.reload(); });
    }

    /* ---------- Stock adjustment ---------- */
    var $stockModal = $('#stockModal');
    var $stockForm = $('#stockForm');
    var stockProductId = null;

    $(document).on('click', '.js-stock', function () {
        var $btn = $(this);
        stockProductId = $btn.data('id');
        $stockForm[0].reset();
        $stockForm.find('.btn-group-toggle label').removeClass('active').first().addClass('active');
        App.clearFieldErrors($stockForm);
        $('#stockProductName').text($btn.data('name'));
        $('#stockCurrent').text($btn.data('stock'));
        $stockModal.modal('show');
    });
    $stockModal.on('shown.bs.modal', function () { $('#stockQty').trigger('focus'); });

    $stockForm.on('submit', function (ev) {
        ev.preventDefault();
        App.clearFieldErrors($stockForm);
        App.post('products/adjust_stock/' + stockProductId, $stockForm.serialize(), $stockForm.find('[type="submit"]'))
            .done(function (res) {
                $stockModal.modal('hide');
                App.toast(res.message);
                if (dt) { dt.ajax.reload(null, false); }
            })
            .fail(failHandler($stockForm, 'Could not update the stock.'));
    });

    /* ---------- Add / edit form ---------- */
    var $form = $('#productForm');
    if ($form.length) {
        $('#track_stock').on('change', function () {
            $('#openingStockGroup').toggle(this.checked);
        });
        $form.on('submit', function (ev) {
            ev.preventDefault();
            App.clearFieldErrors($form);
            App.post($form.attr('action'), $form.serialize(), $form.find('[type="submit"]'))
                .done(function (res) { window.location.href = res.data.redirect; })
                .fail(failHandler($form, 'Could not save the product.'));
        });
    }

    /* ---------- Activate / deactivate product ---------- */
    $(document).on('click', '.js-toggle-product', function () {
        var $btn = $(this);
        var deactivate = $btn.data('status') === 'active';
        App.confirm(
            (deactivate ? 'Deactivate ' : 'Activate ') + $btn.data('name') + '?',
            deactivate ? 'Inactive products cannot be added to new sales. Past sales are not changed.' : '',
            deactivate ? 'Deactivate' : 'Activate'
        ).then(function (ok) {
            if (!ok) { return; }
            App.post('products/toggle_status/' + $btn.data('id'), {}, $btn)
                .done(function (res) {
                    App.toast(res.message);
                    setTimeout(function () { window.location.reload(); }, 600);
                })
                .fail(failHandler(null, 'Could not change the status.'));
        });
    });

    /* ---------- Categories ---------- */
    $(document).on('click', '.js-category-save', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: id ? 'Rename category' : 'New category',
            input: 'text',
            inputValue: $(this).data('name') || '',
            inputAttributes: { maxlength: 100, autocomplete: 'off' },
            showCancelButton: true,
            confirmButtonText: 'Save',
            confirmButtonColor: '#056464',
            reverseButtons: true,
            showLoaderOnConfirm: true,
            preConfirm: function (name) {
                return App.post('products/save_category/' + id, { name: name })
                    .then(function (res) { return res; }, function (res) {
                        if (!res.handled) { Swal.showValidationMessage(res.message || 'Could not save.'); }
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

    $(document).on('click', '.js-category-toggle', function () {
        var $btn = $(this);
        var deactivate = $btn.data('status') === 'active';
        App.confirm((deactivate ? 'Deactivate ' : 'Activate ') + $btn.data('name') + '?', '', deactivate ? 'Deactivate' : 'Activate')
            .then(function (ok) {
                if (!ok) { return; }
                App.post('products/toggle_category/' + $btn.data('id'), {}, $btn)
                    .done(function (res) {
                        App.toast(res.message);
                        setTimeout(function () { window.location.reload(); }, 600);
                    })
                    .fail(failHandler(null, 'Could not change the status.'));
            });
    });
})(jQuery);
