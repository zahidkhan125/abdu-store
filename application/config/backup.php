<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Database backups (see Backup_service)
|--------------------------------------------------------------------------
| A compressed backup (backup_YYYY-MM-DD_HHMMSS.sql.gz) is made:
|   - automatically, by the first page anyone opens each day (backup_auto);
|   - by Windows Task Scheduler running database/backup.bat (optional);
|   - by an admin clicking "Backup now" on the Backups page.
*/

// Folder for backups. The default (application/backups) is blocked from the web
// by application/.htaccess. If you change it, use a folder OUTSIDE htdocs.
$config['backup_dir'] = APPPATH . 'backups';

// Optional second folder that gets a copy of every backup, so one disk failure
// does not lose everything, e.g. 'D:\\StoreBackups' or a Google Drive / OneDrive
// folder. Leave '' to turn off.
$config['backup_copy_dir'] = '';

// Delete backups older than this many days, but always keep the newest backup_min_keep.
$config['backup_keep_days'] = 30;
$config['backup_min_keep']  = 7;

// Full path to mysqldump. '' = find it automatically (MySQL's own bin folder,
// then C:\xampp\mysql\bin, then the PATH).
$config['backup_mysqldump'] = '';

// Make the day's backup on the first page load of the day if none exists yet.
$config['backup_auto'] = TRUE;
