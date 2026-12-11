<?php defined('BASEPATH') OR exit('No direct script access allowed');
$latest = $backups ? $backups[0] : NULL;
$fmt_size = function ($bytes) {
    return $bytes >= 1048576 ? number_format($bytes / 1048576, 1) . ' MB' : number_format($bytes / 1024, 1) . ' KB';
};
?>
<?php if ($problem !== NULL): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= e($problem) ?></div>
<?php endif; ?>
<?php if ( ! empty($status['copy_error'])): ?>
    <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> <?= e($status['copy_error']) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center">
                <span class="mr-auto"><i class="fas fa-database"></i> Database backups</span>
                <button type="button" class="btn btn-success btn-sm js-backup-now"><i class="fas fa-save"></i> Backup now</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                    <tr><th>Date</th><th>File</th><th class="text-right">Size</th><th class="text-right">Download</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($backups)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No backups yet. Click "Backup now".</td></tr>
                    <?php endif; ?>
                    <?php foreach ($backups as $b): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(format_datetime($b['created_at'])) ?></td>
                            <td><code class="small"><?= e($b['name']) ?></code></td>
                            <td class="text-right text-nowrap"><?= e($fmt_size($b['size'])) ?></td>
                            <td class="text-right">
                                <a href="<?= site_url('backups/download/' . rawurlencode($b['name'])) ?>" class="btn btn-sm btn-light" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-info-circle"></i> How backups work</div>
            <div class="card-body small">
                <p>
                    A backup is made <strong>automatically every day</strong>, the first time anyone opens the app that day.
                    Backups older than <?= (int) $keep_days ?> days are deleted (the newest ones are always kept).
                </p>
                <dl class="mb-0">
                    <dt>Last backup</dt>
                    <dd><?= $latest ? e(format_datetime($latest['created_at'])) : '<span class="text-muted">Never</span>' ?></dd>
                    <dt>Saved in</dt>
                    <dd><code><?= e($backup_dir) ?></code></dd>
                    <dt>Second copy</dt>
                    <dd class="mb-0">
                        <?php if (trim((string) $copy_dir) !== ''): ?>
                            <code><?= e($copy_dir) ?></code>
                        <?php else: ?>
                            <span class="text-muted">Off.</span> Set <code>backup_copy_dir</code> in
                            <code>application/config/backup.php</code> to another drive or a Google Drive folder.
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><i class="fas fa-undo"></i> Restoring a backup</div>
            <div class="card-body small">
                <p class="text-danger mb-2">Restoring replaces <strong>all</strong> current data with the backup.
                    Make a fresh backup first.</p>
                <ol class="pl-3 mb-0">
                    <li>Download the backup you need.</li>
                    <li>Open <code>http://localhost/phpmyadmin</code> and click <strong>Import</strong> (at the top, with no database selected).</li>
                    <li>Choose the <code>.sql.gz</code> file and click <strong>Import</strong>.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
