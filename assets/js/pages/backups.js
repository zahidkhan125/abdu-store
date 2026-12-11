/* =====================================================================
   Backups: "Backup now"
   ===================================================================== */
(function ($) {
    'use strict';

    $(document).on('click', '.js-backup-now', function () {
        var $btn = $(this);
        App.post('backups/create', {}, $btn)
            .done(function () { window.location.reload(); })
            .fail(function (res) {
                if (!res.handled) { App.error(res.message || 'Could not make the backup.'); }
            });
    });
})(jQuery);
