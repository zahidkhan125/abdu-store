/* Users page (admin) */
(function ($) {
    'use strict';

    var $form = $('#userForm');
    if ($form.length) {
        $form.on('submit', function (ev) {
            ev.preventDefault();
            App.clearFieldErrors($form);
            App.post($form.attr('action'), $form.serialize(), $form.find('[type="submit"]'))
                .done(function (res) { window.location.href = res.data.redirect; })
                .fail(function (res) {
                    if (res.handled) { return; }
                    if (res.errors && !$.isEmptyObject(res.errors)) {
                        App.showFieldErrors($form, res.errors);
                        $form.find('.is-invalid').first().trigger('focus');
                    } else {
                        App.error(res.message || 'Could not save the user.');
                    }
                });
        });
    }

    $(document).on('click', '.js-reset-password', function () {
        var $btn = $(this);
        Swal.fire({
            title: 'New password for ' + $btn.data('name'),
            html: '<input type="password" id="rpPass" class="swal2-input" placeholder="New password" autocomplete="new-password" maxlength="72">' +
                  '<input type="password" id="rpConfirm" class="swal2-input" placeholder="Repeat password" autocomplete="new-password" maxlength="72">' +
                  '<div class="small text-muted mt-2">They will be asked to choose their own password after logging in with this one.</div>',
            showCancelButton: true,
            confirmButtonText: 'Reset password',
            confirmButtonColor: '#16a34a',
            reverseButtons: true,
            showLoaderOnConfirm: true,
            didOpen: function () { $('#rpPass').trigger('focus'); },
            preConfirm: function () {
                var pass = $('#rpPass').val(), confirm = $('#rpConfirm').val();
                if (pass !== confirm) {
                    Swal.showValidationMessage('The two passwords do not match.');
                    return false;
                }
                return App.post('users/reset_password/' + $btn.data('id'), { password: pass, password_confirm: confirm })
                    .then(function (res) { return res; }, function (res) {
                        if (!res.handled) {
                            var errs = res.errors || {};
                            Swal.showValidationMessage(errs.password || errs.password_confirm || res.message || 'Could not reset the password.');
                        }
                        return false;
                    });
            },
            allowOutsideClick: function () { return !Swal.isLoading(); }
        }).then(function (r) {
            if (r.isConfirmed && r.value) {
                App.toast(r.value.message);
                setTimeout(function () { window.location.reload(); }, 900);
            }
        });
    });

    $(document).on('click', '.js-toggle-user', function () {
        var $btn = $(this);
        var deactivate = $btn.data('status') === 'active';
        App.confirm(
            (deactivate ? 'Deactivate ' : 'Activate ') + $btn.data('name') + '?',
            deactivate ? 'They will be logged out and cannot log in until activated again.' : 'They will be able to log in again.',
            deactivate ? 'Deactivate' : 'Activate'
        ).then(function (ok) {
            if (!ok) { return; }
            App.post('users/toggle_status/' + $btn.data('id'), {}, $btn)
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
