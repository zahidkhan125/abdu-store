/* =====================================================================
   General Store - shared JavaScript
   Loaded on every page after jQuery, Bootstrap, DataTables, SweetAlert2.
   ===================================================================== */
var App = (function ($) {
    'use strict';

    var csrfName = $('meta[name="csrf-name"]').attr('content');
    var csrfHash = $('meta[name="csrf-hash"]').attr('content');
    var baseUrl  = $('meta[name="base-url"]').attr('content') || '/';

    /* ---------- CSRF token on every non-GET AJAX request ---------- */
    $.ajaxPrefilter(function (options) {
        if (!csrfName || (options.type || 'GET').toUpperCase() === 'GET') {
            return;
        }
        if (window.FormData && options.data instanceof FormData) {
            if (!options.data.has(csrfName)) {
                options.data.append(csrfName, csrfHash);
            }
        } else if (typeof options.data === 'string' || options.data === undefined || options.data === null) {
            var token = encodeURIComponent(csrfName) + '=' + encodeURIComponent(csrfHash);
            options.data = options.data ? options.data + '&' + token : token;
        } else if ($.isPlainObject(options.data)) {
            options.data[csrfName] = csrfHash;
        }
    });

    /* ---------- Global AJAX error handling ---------- */
    $(document).ajaxError(function (event, xhr) {
        if (xhr.status === 401) {
            Swal.fire({ icon: 'warning', title: 'Session expired', text: 'Please log in again.' })
                .then(function () { window.location.href = baseUrl + 'login'; });
        } else if (xhr.status === 403 && !(xhr.responseJSON && xhr.responseJSON.message)) {
            // CodeIgniter CSRF failure returns HTML, not JSON.
            Swal.fire({ icon: 'warning', title: 'Page expired', text: 'Please reload the page and try again.' });
        }
    });

    /* ---------- Sidebar toggle (mobile) ---------- */
    // Phone/tablet: slide the sidebar over the page. Computer: collapse it
    // (remembered in this browser).
    var $wrapper = $('#appWrapper');
    var isDesktop = function () { return window.matchMedia('(min-width: 992px)').matches; };
    try {
        if (window.localStorage.getItem('sidebarCollapsed') === '1') { $wrapper.addClass('sidebar-collapsed'); }
    } catch (e) { /* storage blocked */ }
    $('#sidebarToggle').on('click', function () {
        if (isDesktop()) {
            $wrapper.toggleClass('sidebar-collapsed');
            try { window.localStorage.setItem('sidebarCollapsed', $wrapper.hasClass('sidebar-collapsed') ? '1' : '0'); } catch (e) { /* ignore */ }
        } else {
            $wrapper.toggleClass('sidebar-open');
        }
    });
    $('#sidebarBackdrop').on('click', function () { $wrapper.removeClass('sidebar-open'); });

    /* ---------- Top bar: find a customer and open their profile ---------- */
    $(function () {
        var $find = $('#globalCustomerSearch');
        if (!$find.length) { return; }
        App.autocomplete($find, {
            source: $find.data('source'),
            empty: 'No customer found.',
            render: function (c) {
                var owes = parseFloat(c.current_balance) > 0;
                return '<div class="d-flex"><span class="mr-auto">' + App.escape(c.name) +
                    ' <small class="text-muted">' + App.escape(c.customer_code) + ' · ' + App.escape(c.mobile) + '</small>' +
                    (c.status !== 'active' ? ' <span class="badge badge-secondary">Inactive</span>' : '') + '</span>' +
                    '<small class="' + (owes ? 'text-danger' : 'text-muted') + '">' + App.escape(c.balance_formatted) + '</small></div>';
            },
            select: function (c) {
                $find.val('');
                window.location.href = App.url('customers/view/' + c.id);
            }
        });
    });

    /* ---------- Print buttons ---------- */
    $(document).on('click', '.js-print', function () { window.print(); });

    /**
     * How to open WhatsApp (setting whatsapp_open_with):
     *   web  - WhatsApp Web in the browser (best on a computer)
     *   app  - the installed WhatsApp app (whatsapp://, best on a phone)
     *   wame - wa.me link (redirects to api.whatsapp.com; blocked on some networks)
     *   auto - app on phones/tablets, web on computers
     */
    function whatsappMode() {
        var mode = $('meta[name="whatsapp-open-with"]').attr('content') || 'auto';
        if (mode === 'web' || mode === 'app' || mode === 'wame') { return mode; }
        return /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) ? 'app' : 'web';
    }

    function whatsappFallback(urls, text) {
        return Swal.fire({
            icon: 'info', title: 'Message ready',
            html: '<p class="small">' + escape(text) + '</p>' +
                '<a class="btn btn-whatsapp m-1" target="store_whatsapp" href="' + escape(urls.web) + '">' +
                '<i class="fab fa-whatsapp"></i> WhatsApp Web</a>' +
                '<a class="btn btn-outline-success m-1" href="' + escape(urls.app) + '">' +
                '<i class="fas fa-desktop"></i> WhatsApp app</a>',
            showConfirmButton: false, showCloseButton: true
        });
    }

    /* ---------- WhatsApp (click-to-chat) ----------
       <button class="js-whatsapp" data-type="sale|payment|balance" data-id="N">
       1. fetch the message built from the template
       2. let the shopkeeper edit it
       3. log it and open WhatsApp with the text filled in */
    $(document).on('click', '.js-whatsapp', function () {
        var $btn = $(this);
        var type = $btn.data('type'), id = $btn.data('id');
        $btn.prop('disabled', true);
        $.getJSON(url('whatsapp/compose'), { type: type, id: id })
            .done(function (res) {
                var d = res.data;
                var win = null;
                var mode = whatsappMode();
                Swal.fire({
                    title: 'WhatsApp to ' + d.customer_name,
                    html: '<div class="small text-muted mb-1">' + escape(d.phone_display) + '. You can edit the message.</div>',
                    input: 'textarea',
                    inputValue: d.message,
                    inputAttributes: { rows: 12, maxlength: 4000 },
                    customClass: { input: 'wa-message' },
                    width: 600,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fab fa-whatsapp"></i> Open WhatsApp',
                    confirmButtonColor: '#25d366',
                    reverseButtons: true,
                    showLoaderOnConfirm: true,
                    preConfirm: function (message) {
                        if (!$.trim(message)) {
                            Swal.showValidationMessage('The message is empty.');
                            return false;
                        }
                        // Open the tab during the click, so pop-up blockers allow it.
                        // One named tab is reused for every message.
                        if (mode !== 'app') {
                            win = window.open('', 'store_whatsapp');
                        }
                        return post('whatsapp/log', { type: type, id: id, message: message })
                            .then(function (r) { return r; }, function (r) {
                                if (win) { win.close(); }
                                if (!r.handled) { Swal.showValidationMessage(r.message || 'Could not prepare the message.'); }
                                return false;
                            });
                    },
                    allowOutsideClick: function () { return !Swal.isLoading(); }
                }).then(function (r) {
                    if (!r.isConfirmed || !r.value) { return; }
                    var urls = r.value.data.urls;
                    if (mode === 'app') {
                        // Opens the installed WhatsApp app; this page stays.
                        window.location.href = urls.app;
                        whatsappFallback(urls, 'If WhatsApp did not open, try one of these:');
                    } else if (win && !win.closed) {
                        win.opener = null;
                        win.location.href = urls[mode];
                    } else {
                        whatsappFallback(urls, 'The browser blocked the new tab. Open WhatsApp with:');
                    }
                });
            })
            .fail(function (xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.message;
                if (msg && xhr.status !== 401) { error(msg); }
            })
            .always(function () { $btn.prop('disabled', false); });
    });

    /* ---------- Prevent double submit on classic forms ---------- */
    $(document).on('submit', 'form[data-once]', function () {
        var $btn = $(this).find('[type="submit"]');
        if ($(this).data('submitted')) {
            return false;
        }
        $(this).data('submitted', true);
        $btn.prop('disabled', true).prepend('<span class="spinner-border spinner-border-sm mr-1"></span>');
    });

    /* ---------- Public helpers ---------- */
    function url(path) {
        if (/^https?:\/\//i.test(String(path))) {
            return String(path);
        }
        return baseUrl + String(path || '').replace(/^\/+/, '');
    }

    function toast(message, icon) {
        Swal.fire({
            toast: true, position: 'top-end', timer: 3000, timerProgressBar: true,
            showConfirmButton: false, icon: icon || 'success', title: message
        });
    }

    function error(message, title) {
        return Swal.fire({ icon: 'error', title: title || 'Error', text: message });
    }

    /**
     * Ask for confirmation. Returns a Promise resolving to true/false.
     */
    function confirm(title, text, confirmText) {
        return Swal.fire({
            icon: 'question', title: title, text: text || '',
            showCancelButton: true, confirmButtonText: confirmText || 'Yes',
            confirmButtonColor: '#056464', reverseButtons: true, focusCancel: true
        }).then(function (r) { return r.isConfirmed; });
    }

    function flash(messages) {
        if (messages && messages.success) { toast(messages.success, 'success'); }
        if (messages && messages.error)   { error(messages.error); }
    }

    /**
     * Show server validation errors next to form fields.
     * errors = { field_name: "message" }
     */
    function showFieldErrors($form, errors) {
        clearFieldErrors($form);
        $.each(errors || {}, function (field, msg) {
            var $input = $form.find('[name="' + field + '"]');
            $input.addClass('is-invalid');
            var $fb = $input.closest('.form-group').find('.invalid-feedback');
            if (!$fb.length) {
                $fb = $('<div class="invalid-feedback d-block"></div>').appendTo($input.closest('.form-group'));
            }
            $fb.text(msg);
        });
    }

    function clearFieldErrors($form) {
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').text('');
    }

    /**
     * POST helper for JSON endpoints: handles button spinner, errors and toasts.
     * Returns jqXHR; .done() receives the server payload when success=true.
     */
    function post(path, data, $button) {
        var original;
        if ($button) {
            original = $button.html();
            $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
        }
        var d = $.Deferred();
        $.ajax({ url: url(path), type: 'POST', data: data, dataType: 'json',
                 processData: !(window.FormData && data instanceof FormData),
                 contentType: (window.FormData && data instanceof FormData) ? false : 'application/x-www-form-urlencoded; charset=UTF-8' })
            .done(function (res) {
                if (res && res.success) { d.resolve(res); } else { d.reject(res || {}); }
            })
            .fail(function (xhr) {
                if (xhr.status === 401 || (xhr.status === 403 && !xhr.responseJSON)) { d.reject({ handled: true }); return; }
                d.reject(xhr.responseJSON || { message: 'Could not reach the server. Check your connection and try again.' });
            })
            .always(function () {
                if ($button) { $button.prop('disabled', false).html(original); }
            });
        return d.promise();
    }

    /**
     * Format a number as money for display only (server is authoritative).
     */
    function money(value) {
        var n = Number(value) || 0;
        var hasFraction = Math.round(n * 100) % 100 !== 0;
        return n.toLocaleString('en-US', {
            minimumFractionDigits: hasFraction ? 2 : 0, maximumFractionDigits: 2
        });
    }

    /**
     * HTML-escape a value before inserting it into markup.
     */
    function escape(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    /**
     * Search-as-you-type dropdown under an input.
     * opts: source (url returning {data: [...]}, called with ?q=),
     *       render(item) -> HTML, select(item), empty (text), minLength
     * The input's parent must be position: relative.
     */
    function autocomplete($input, opts) {
        var $menu = $('<div class="dropdown-menu ac-menu"></div>').insertAfter($input.closest('.input-group').length ? $input.closest('.input-group') : $input);
        var timer = null, xhr = null, items = [], active = -1;

        function close() { $menu.removeClass('show').empty(); items = []; active = -1; }
        function highlight() {
            $menu.children('.dropdown-item').removeClass('active').eq(active).addClass('active')
                .each(function () { this.scrollIntoView({ block: 'nearest' }); });
        }
        function choose(i) {
            var item = items[i];
            close();
            if (item) { opts.select(item); }
        }
        function render(list) {
            items = list || [];
            active = items.length ? 0 : -1;
            $menu.empty();
            if (!items.length) {
                $menu.append('<span class="dropdown-item-text text-muted small">' + escape(opts.empty || 'No matches') + '</span>');
            }
            $.each(items, function (i, item) {
                $('<button type="button" class="dropdown-item"></button>').html(opts.render(item))
                    .on('mousedown', function (e) { e.preventDefault(); choose(i); })
                    .appendTo($menu);
            });
            highlight();
            $menu.addClass('show');
        }

        function load(q) {
            if (xhr) { xhr.abort(); }
            xhr = $.getJSON(url(opts.source), { q: q }).done(function (res) {
                if ($.trim($input.val()) !== q) { return; }
                var list = (res.data || []).slice();
                // opts.extra(q): one more choice after the matches (e.g. "sell as custom item").
                var extra = (opts.extra && q !== '') ? opts.extra(q, list) : null;
                if (extra) { list.push(extra); }
                render(list);
            });
        }

        $input.on('input', function () {
            clearTimeout(timer);
            var q = $.trim($input.val());
            if (q === '' && opts.showOnFocus) { load(''); return; }
            if (q.length < (opts.minLength || 1)) { close(); return; }
            timer = setTimeout(function () { load(q); }, 200);
        });
        // opts.showOnFocus: list the first items (server returns them for an empty q)
        // as soon as the box is focused or clicked while empty.
        if (opts.showOnFocus) {
            $input.on('focus click', function () {
                if ($.trim($input.val()) === '' && !$menu.hasClass('show')) { load(''); }
            });
            if ($input.is(':focus')) { load(''); }   // box had autofocus before this ran
        }
        $input.on('keydown', function (e) {
            if (!$menu.hasClass('show') || !items.length) {
                if (e.key === 'Escape') { close(); }
                return;
            }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                highlight();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                choose(active);
            } else if (e.key === 'Escape') {
                close();
            }
        });
        $input.on('blur', function () { setTimeout(close, 150); });
        return { close: close };
    }

    /** "1,500.5" -> 150050 paisa, or null when invalid. Display maths only. */
    function toPaisa(value) {
        var v = String(value === undefined || value === null ? '' : value).replace(/[,\s]/g, '');
        var m = /^(\d{1,10})(?:\.(\d{0,2}))?$/.exec(v);
        if (!m) { return null; }
        return parseInt(m[1], 10) * 100 + parseInt(((m[2] || '') + '00').slice(0, 2), 10);
    }

    /** "2.5" -> 2500 milli-units, or null when invalid. */
    function toMilli(value) {
        var v = String(value === undefined || value === null ? '' : value).replace(/[,\s]/g, '');
        var m = /^(\d{1,7})(?:\.(\d{0,3}))?$/.exec(v);
        if (!m) { return null; }
        return parseInt(m[1], 10) * 1000 + parseInt(((m[2] || '') + '000').slice(0, 3), 10);
    }

    /** Integer paisa -> "Rs. 1,250.50" for display. */
    function formatPaisa(paisa) {
        var sym = $('meta[name="currency-symbol"]').attr('content') || 'Rs.';
        return sym + ' ' + money(paisa / 100);
    }

    return {
        url: url, toast: toast, error: error, confirm: confirm, flash: flash,
        post: post, money: money, escape: escape, autocomplete: autocomplete,
        toPaisa: toPaisa, toMilli: toMilli, formatPaisa: formatPaisa,
        whatsappMode: whatsappMode, whatsappFallback: whatsappFallback,
        showFieldErrors: showFieldErrors, clearFieldErrors: clearFieldErrors
    };
})(jQuery);
