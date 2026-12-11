/* =====================================================================
   Sales: list, new sale screen, receipt (print / void)
   The server recalculates every amount; numbers here are for display.
   ===================================================================== */
(function ($) {
    'use strict';

    /* ---------- List ---------- */
    var $table = $('#salesTable');
    if ($table.length) {
        var PAY = { paid: 'success', partial: 'warning', credit: 'danger' };
        var dt = $table.DataTable({
            serverSide: true,
            processing: true,
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']],
            searchDelay: 400,
            language: {
                search: '', searchPlaceholder: 'Search ref # or customer',
                emptyTable: 'No sales in this period.', zeroRecords: 'No matching sales.'
            },
            ajax: {
                url: $table.data('source'),
                data: function (d) {
                    d.from = $('#filterFrom').val();
                    d.to = $('#filterTo').val();
                    d.payment_status = $('#filterPayment').val();
                    d.status = $('#filterStatus').val();
                },
                dataSrc: function (json) {
                    $('#sumTotal').text(json.sums.total);
                    $('#sumReceived').text(json.sums.received);
                    $('#sumDue').text(json.sums.due);
                    return json.data;
                }
            },
            createdRow: function (tr, row) {
                if (row.status === 'void') { $(tr).addClass('text-muted row-void'); }
            },
            columns: [
                {
                    data: 'reference_no', responsivePriority: 1,
                    render: function (v, type, row) {
                        return '<a href="' + App.url('sales/view/' + row.id) + '">' + App.escape(v) + '</a>';
                    }
                },
                { data: 'sale_date', render: $.fn.dataTable.render.text() },
                {
                    data: 'customer_name', responsivePriority: 2,
                    render: function (v, type, row) {
                        if (!row.customer_id) { return '<span class="text-muted">Walk-in</span>'; }
                        return '<a href="' + App.url('customers/view/' + row.customer_id) + '">' + App.escape(v) + '</a>';
                    }
                },
                { data: 'total', className: 'text-right text-nowrap', responsivePriority: 3, render: $.fn.dataTable.render.text() },
                { data: 'received', className: 'text-right text-nowrap', render: $.fn.dataTable.render.text() },
                {
                    data: 'due', className: 'text-right text-nowrap',
                    render: function (v, type, row) {
                        return '<span class="' + (row.has_due ? 'text-danger font-weight-bold' : '') + '">' + App.escape(v) + '</span>';
                    }
                },
                {
                    data: 'payment_status', orderable: false,
                    render: function (v, type, row) {
                        if (row.status === 'void') { return '<span class="badge badge-dark">Void</span>'; }
                        return '<span class="badge badge-' + (PAY[v] || 'light') + '">' +
                            App.escape(v.charAt(0).toUpperCase() + v.slice(1)) + '</span>';
                    }
                }
            ]
        });

        $('#filterFrom, #filterTo, #filterPayment, #filterStatus').on('change', function () { dt.ajax.reload(); });
        $('#filterAllDates').on('click', function () {
            $('#filterFrom, #filterTo').val('');
            dt.ajax.reload();
        });
    }

    /* ---------- New sale ---------- */
    var $form = $('#saleForm');
    if ($form.length) {
        var $tbody = $('#itemsTable tbody');
        var $received = $('#amountReceived');
        var lineIndex = 0;
        // How "Received" is filled:
        //   auto   = customer sale: 0 (all udhar); walk-in: full total
        //   full   = full total ("Full amount" button)
        //   manual = whatever the user typed
        var receivedMode = 'auto';
        var customer = null;           // { id, name, current_balance, ... }

        /* Add a product line (or +1 qty if it is already on the bill) */
        var addProduct = function (p) {
            var $existing = $tbody.find('tr[data-product="' + p.id + '"]').first();
            if ($existing.length) {
                var $q = $existing.find('.js-qty');
                var milli = App.toMilli($q.val());
                $q.val(milli === null ? '1' : String((milli + 1000) / 1000));
                recalc();
                $q.trigger('focus').trigger('select');
                return;
            }
            var i = lineIndex++;
            var stock = p.stock === null ? '' :
                '<span class="' + (parseFloat(p.stock) <= 0 ? 'text-danger' : 'text-muted') + '"> · stock ' + App.escape(p.stock) + '</span>';
            var $tr = $(
                '<tr data-product="' + p.id + '">' +
                '<td><div class="form-group">' +
                '<input type="hidden" name="items[' + i + '][product_id]" value="' + p.id + '">' +
                '<div class="font-weight-bold">' + App.escape(p.name) + '</div>' +
                '<div class="small text-muted">' + App.escape(p.unit) + stock + '</div>' +
                '</div></td>' +
                '<td><div class="form-group"><input type="text" class="form-control form-control-sm text-right js-qty" inputmode="decimal"' +
                ' name="items[' + i + '][qty]" value="1"><div class="invalid-feedback"></div></div></td>' +
                '<td><div class="form-group"><input type="text" class="form-control form-control-sm text-right js-price" inputmode="decimal"' +
                ' name="items[' + i + '][unit_price]" placeholder="Price"><div class="invalid-feedback"></div></div></td>' +
                '<td class="text-right font-weight-bold js-line-total">-</td>' +
                '<td class="text-right"><button type="button" class="btn btn-sm btn-link text-danger js-remove" title="Remove">' +
                '<i class="fas fa-times"></i></button></td>' +
                '</tr>'
            );
            $tr.find('.js-price').val(p.selling_price || '');
            $tbody.find('.empty-row').hide();
            $tbody.append($tr);
            recalc();
            // Focus where the shopkeeper most likely types next.
            (p.selling_price ? $tr.find('.js-qty') : $tr.find('.js-price')).trigger('focus').trigger('select');
        };

        /* Add a custom item: not in the product list, name typed on the bill, no stock. */
        var addCustom = function (name) {
            var i = lineIndex++;
            var $tr = $(
                '<tr data-product="custom">' +
                '<td><div class="form-group">' +
                '<input type="hidden" name="items[' + i + '][product_id]" value="">' +
                '<input type="text" class="form-control form-control-sm font-weight-bold js-name" maxlength="150"' +
                ' name="items[' + i + '][name]" placeholder="Item name">' +
                '<div class="small text-muted">Custom item &middot; not in product list</div>' +
                '<div class="invalid-feedback"></div></div></td>' +
                '<td><div class="form-group"><input type="text" class="form-control form-control-sm text-right js-qty" inputmode="decimal"' +
                ' name="items[' + i + '][qty]" value="1"><div class="invalid-feedback"></div></div></td>' +
                '<td><div class="form-group"><input type="text" class="form-control form-control-sm text-right js-price" inputmode="decimal"' +
                ' name="items[' + i + '][unit_price]" placeholder="Price"><div class="invalid-feedback"></div></div></td>' +
                '<td class="text-right font-weight-bold js-line-total">-</td>' +
                '<td class="text-right"><button type="button" class="btn btn-sm btn-link text-danger js-remove" title="Remove">' +
                '<i class="fas fa-times"></i></button></td>' +
                '</tr>'
            );
            $tr.find('.js-name').val(name || '');
            $tbody.find('.empty-row').hide();
            $tbody.append($tr);
            recalc();
            (name ? $tr.find('.js-price') : $tr.find('.js-name')).trigger('focus');
        };
        $('#addCustomItem').on('click', function () {
            var typed = $.trim($('#productSearch').val());
            $('#productSearch').val('');
            $('#itemsError').text('');
            addCustom(typed);
        });

        var recalc = function () {
            var subtotal = 0, ok = true;
            $tbody.find('tr[data-product]').each(function () {
                var $tr = $(this);
                var qty = App.toMilli($tr.find('.js-qty').val());
                var price = App.toPaisa($tr.find('.js-price').val());
                if (qty === null || price === null) {
                    ok = false;
                    $tr.find('.js-line-total').text('-');
                    return;
                }
                var line = Math.floor((qty * price + 500) / 1000);
                subtotal += line;
                $tr.find('.js-line-total').text(App.money(line / 100));
            });
            var discount = App.toPaisa($('#discount').val() || '0') || 0;
            var total = Math.max(0, subtotal - discount);
            if (receivedMode !== 'manual') {
                var fill = (receivedMode === 'full' || !customer) ? total : 0;
                $received.val(fill ? App.money(fill / 100).replace(/,/g, '') : (customer ? '0' : ''));
            }
            var received = App.toPaisa($received.val() || '0');
            var due = received === null ? 0 : Math.max(0, total - received);

            $('#subtotalText').text(App.formatPaisa(subtotal) + (ok ? '' : ' *'));
            $('#totalText').text(App.formatPaisa(total));
            $('#dueText').text(App.formatPaisa(due));
            if (customer) {
                var before = Math.round(parseFloat(customer.current_balance) * 100) || 0;
                $('#newBalanceText').text(App.formatPaisa(before + due));
            }
            $tbody.find('.empty-row').toggle($tbody.find('tr[data-product]').length === 0);
        };

        App.autocomplete($('#productSearch'), {
            source: $('#productSearch').data('source'),
            empty: 'No active product found.',
            showOnFocus: true,
            // Always offer to sell what was typed as a custom item.
            extra: function (q) { return { custom: true, name: q }; },
            render: function (p) {
                if (p.custom) {
                    return '<span class="text-primary"><i class="fas fa-plus-circle"></i> Sell "' + App.escape(p.name) +
                        '" as a custom item</span> <small class="text-muted">(not in product list)</small>';
                }
                return '<div class="d-flex"><span class="mr-auto">' + App.escape(p.name) +
                    ' <small class="text-muted">' + App.escape(p.unit) + '</small></span>' +
                    '<small class="text-muted">' + (p.selling_price ? App.escape(p.selling_price) : 'no price') +
                    (p.stock !== null ? ' · stock ' + App.escape(p.stock) : '') + '</small></div>';
            },
            select: function (p) {
                $('#productSearch').val('');
                $('#itemsError').text('');
                if (p.custom) { addCustom(p.name); } else { addProduct(p); }
            }
        });

        /* Customer */
        var setCustomer = function (c) {
            customer = c;
            $('#customerId').val(c ? c.id : '');
            $('#customerError').text('');
            $('#customerPicker').toggleClass('d-none', !!c);
            $('#customerChosen').toggleClass('d-none', !c);
            $('#newBalanceRow').toggleClass('d-none', !c);
            $('#btnCredit').toggle(!!c);
            $('#saveSaleWhatsapp').toggleClass('d-none', !c);
            // Customer sales start as all udhar; walk-in sales are paid in full.
            receivedMode = 'auto';
            if (c) {
                $('#customerName').text(c.name);
                $('#customerMeta').text(c.customer_code + ' · ' + c.mobile);
                $('#customerBalance').text(c.balance_formatted);
            } else {
                $('#customerSearch').val('');
            }
            recalc();
        };

        App.autocomplete($('#customerSearch'), {
            source: $('#customerSearch').data('source'),
            empty: 'No active customer found.',
            showOnFocus: true,
            render: function (c) {
                var owes = parseFloat(c.current_balance) > 0;
                return '<div class="d-flex"><span class="mr-auto">' + App.escape(c.name) +
                    ' <small class="text-muted">' + App.escape(c.customer_code) + ' · ' + App.escape(c.mobile) + '</small></span>' +
                    '<small class="' + (owes ? 'text-danger' : 'text-muted') + '">' + App.escape(c.balance_formatted) + '</small></div>';
            },
            select: setCustomer
        });
        $('#customerClear').on('click', function () { setCustomer(null); $('#customerSearch').trigger('focus'); });
        $('#btnCredit').hide();

        /* Inputs */
        $tbody.on('input', '.js-qty, .js-price', recalc);
        $tbody.on('click', '.js-remove', function () {
            $(this).closest('tr').remove();
            recalc();
            $('#productSearch').trigger('focus');
        });
        $('#discount').on('input', recalc);
        $received.on('input', function () { receivedMode = 'manual'; recalc(); });
        $('#btnFull').on('click', function () { receivedMode = 'full'; recalc(); });
        $('#btnCredit').on('click', function () { receivedMode = 'auto'; recalc(); });

        // Enter in a line input moves back to product search instead of submitting.
        $tbody.on('keydown', 'input', function (e) {
            if (e.key !== 'Enter') { return; }
            e.preventDefault();
            if ($(this).hasClass('js-name')) {
                $(this).closest('tr').find('.js-price').trigger('focus');
            } else {
                $('#productSearch').trigger('focus');
            }
        });
        $('#productSearch, #customerSearch').on('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); }
        });

        /* Save (optionally followed by WhatsApp) */
        var saved = false;
        var $saveButtons = $('#saveSale, #saveSaleWhatsapp');

        var validateSale = function () {
            App.clearFieldErrors($form);
            $('#itemsError, #customerError').text('');
            if (!$tbody.find('tr[data-product]').length) {
                $('#itemsError').text('Add at least one item.');
                $('#productSearch').trigger('focus');
                return false;
            }
            return true;
        };

        var goToReceipt = function (href) {
            saved = true;
            $saveButtons.prop('disabled', true);
            window.location.href = href;
        };

        var saveFailed = function (res) {
            if (res.handled) { return; }
            var errors = $.extend({}, res.errors || {});
            if (errors.items) { $('#itemsError').text(errors.items); delete errors.items; }
            if (errors.customer_id) { $('#customerError').text(errors.customer_id); delete errors.customer_id; }
            if (!$.isEmptyObject(errors)) {
                App.showFieldErrors($form, errors);
                $form.find('.is-invalid').first().trigger('focus');
            }
            if ($.isEmptyObject(res.errors || {})) {
                App.error(res.message || 'Could not save the sale.');
            }
        };

        /**
         * After the sale is saved, open WhatsApp with the purchase message,
         * then show the receipt. The sale is never undone by a WhatsApp problem.
         */
        var openWhatsappThenReceipt = function (wa, win, mode, receipt) {
            saved = true;
            $saveButtons.prop('disabled', true);
            if (!wa || wa.error || !wa.urls) {
                if (win && !win.closed) { win.close(); }
                Swal.fire({ icon: 'warning', title: 'Sale saved',
                            text: (wa && wa.error) || 'The WhatsApp message could not be prepared.',
                            confirmButtonText: 'Show receipt' })
                    .then(function () { goToReceipt(receipt); });
                return;
            }
            if (mode === 'app') {
                window.location.href = wa.urls.app;
                App.whatsappFallback(wa.urls, 'Sale saved. If WhatsApp did not open, try one of these. Close this to see the receipt.')
                    .then(function () { goToReceipt(receipt); });
            } else if (win && !win.closed) {
                try { win.opener = null; } catch (e) { /* cross-origin tab */ }
                win.location.href = wa.urls[mode];
                goToReceipt(receipt);
            } else {
                App.whatsappFallback(wa.urls, 'Sale saved. The browser blocked the new tab. Open WhatsApp with:')
                    .then(function () { goToReceipt(receipt); });
            }
        };

        var saveSale = function ($btn, sendWhatsapp) {
            if (!validateSale()) { return; }
            var win = null, mode = null;
            if (sendWhatsapp) {
                mode = App.whatsappMode();
                // Open the tab during the click so pop-up blockers allow it;
                // it is pointed at WhatsApp once the sale is saved.
                if (mode !== 'app') {
                    win = window.open('', 'store_whatsapp');
                    try {
                        if (win && win.location.href === 'about:blank') {
                            win.document.title = 'WhatsApp';
                            win.document.body.innerHTML = '<p style="font:16px sans-serif;padding:2em">Preparing WhatsApp message...</p>';
                        }
                    } catch (e) { /* tab already shows WhatsApp Web */ }
                }
            }
            var data = $form.serialize() + (sendWhatsapp ? '&send_whatsapp=1' : '');
            $saveButtons.not($btn).prop('disabled', true);
            App.post($form.attr('action'), data, $btn)
                .done(function (res) {
                    // App.post re-enables its button after this runs; keep both off.
                    setTimeout(function () { $saveButtons.prop('disabled', true); }, 0);
                    if (sendWhatsapp) {
                        openWhatsappThenReceipt(res.data.whatsapp, win, mode, res.data.redirect);
                    } else {
                        goToReceipt(res.data.redirect);
                    }
                })
                .fail(function (res) {
                    if (win && !win.closed) {
                        try { if (win.location.href === 'about:blank') { win.close(); } } catch (e) { /* keep WhatsApp Web open */ }
                    }
                    $saveButtons.prop('disabled', false);
                    saveFailed(res);
                });
        };

        $form.on('submit', function (ev) {
            ev.preventDefault();
            saveSale($('#saveSale'), false);
        });
        $('#saveSaleWhatsapp').on('click', function () {
            saveSale($(this), true);
        });

        // Warn before leaving with an unsaved bill.
        $(window).on('beforeunload', function () {
            if ($tbody.find('tr[data-product]').length && !saved) {
                return 'The sale is not saved yet.';
            }
        });
    }

    /* ---------- Receipt ---------- */

    $(document).on('click', '.js-void-sale', function () {
        var $btn = $(this);
        Swal.fire({
            icon: 'warning',
            title: 'Void sale ' + $btn.data('ref') + '?',
            html: 'The customer\'s balance and the stock will be reversed.<br>This cannot be undone.',
            input: 'text',
            inputPlaceholder: 'Reason (required)',
            inputAttributes: { maxlength: 255 },
            showCancelButton: true,
            confirmButtonText: 'Void sale',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true,
            showLoaderOnConfirm: true,
            preConfirm: function (reason) {
                if (!$.trim(reason)) {
                    Swal.showValidationMessage('Please give a reason.');
                    return false;
                }
                return App.post('sales/void/' + $btn.data('id'), { reason: reason })
                    .then(function (res) { return res; }, function (res) {
                        if (!res.handled) { Swal.showValidationMessage(res.message || 'Could not void the sale.'); }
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
