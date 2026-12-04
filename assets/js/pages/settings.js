/* Settings page */
(function ($) {
    'use strict';

    var $form = $('#settingsForm');
    if (!$form.length) { return; }

    // Click a {{placeholder}} to insert it at the cursor of its template.
    $form.on('click', '.js-placeholder', function () {
        var el = document.getElementById($(this).data('target'));
        var text = $(this).text();
        var start = el.selectionStart || 0, end = el.selectionEnd || 0;
        el.value = el.value.slice(0, start) + text + el.value.slice(end);
        el.focus();
        el.selectionStart = el.selectionEnd = start + text.length;
    });

    $('#remove_logo').on('change', function () {
        $('#currentLogo').toggleClass('settings-logo-removed', this.checked);
    });

    $form.on('submit', function (ev) {
        ev.preventDefault();
        App.clearFieldErrors($form);
        App.post($form.attr('action'), new FormData(this), $form.find('[type="submit"]'))
            .done(function (res) { window.location.href = res.data.redirect; })
            .fail(function (res) {
                if (res.handled) { return; }
                if (res.errors && !$.isEmptyObject(res.errors)) {
                    App.showFieldErrors($form, res.errors);
                    $form.find('.is-invalid').first().trigger('focus');
                } else {
                    App.error(res.message || 'Could not save the settings.');
                }
            });
    });
})(jQuery);
