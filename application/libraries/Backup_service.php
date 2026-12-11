<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Database backups with mysqldump, gzip-compressed.
 *
 *   application/backups/backup_2026-12-11_093015.sql.gz   one file per backup
 *   application/backups/status.json                       last success / last error
 *
 * A backup is a full dump of the app database (tables, data, triggers) with
 * CREATE DATABASE / USE, so it can be restored with phpMyAdmin → Import.
 * Settings are in application/config/backup.php.
 */
class Backup_service
{
    const NAME_RE = '/^backup_(\d{4}-\d{2}-\d{2})_(\d{2})(\d{2})(\d{2})\.sql\.gz$/';

    /** After a failed automatic backup, wait this long before trying again. */
    const RETRY_AFTER_SECONDS = 3600;

    /** Show a warning when the newest backup is older than this. */
    const STALE_AFTER_DAYS = 2;

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('backup', TRUE);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Make today's backup if there is none yet. Never throws: a failure is
     * logged and recorded in status.json, and retried an hour later.
     *
     * @return bool TRUE when a backup was made now
     */
    public function ensure_daily()
    {
        if ( ! $this->cfg('backup_auto')) {
            return FALSE;
        }
        try {
            if ($this->has_backup_for(date('Y-m-d'))) {
                return FALSE;
            }
            $status = $this->status();
            if ( ! empty($status['last_error_at'])
                && time() - strtotime($status['last_error_at']) < self::RETRY_AFTER_SECONDS) {
                return FALSE;
            }
            $this->create('auto');
            return TRUE;
        } catch (Exception $e) {
            // App_exception "already running" or a failure already recorded by create().
            return FALSE;
        }
    }

    /**
     * Make a backup now.
     *
     * @param string $trigger auto | manual | scheduled (recorded in status.json)
     * @return array name, size, created_at
     */
    public function create($trigger = 'manual')
    {
        $dir  = $this->backup_dir();
        $lock = fopen($dir . DIRECTORY_SEPARATOR . '.lock', 'c');
        if ( ! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new App_exception('A backup is already running. Please wait a minute and try again.');
        }

        $name  = 'backup_' . date('Y-m-d_His') . '.sql.gz';
        $final = $dir . DIRECTORY_SEPARATOR . $name;
        $sql   = $final . '.sql.part';
        $gz    = $final . '.part';

        try {
            $this->dump($sql);
            $this->compress($sql, $gz);
            if ( ! rename($gz, $final)) {
                throw new RuntimeException('Could not rename the finished backup file.');
            }

            $copy_error = $this->copy_to_second_folder($final, $name);
            $this->prune($dir);

            $this->write_status(array(
                'last_success_at' => now_datetime(),
                'last_success'    => $name,
                'last_trigger'    => $trigger,
                'last_error'      => NULL,
                'last_error_at'   => NULL,
                'copy_error'      => $copy_error,
            ));
            log_message('info', 'Backup created: ' . $name . ' (' . $trigger . ')');

            return array('name' => $name, 'size' => filesize($final), 'created_at' => now_datetime());
        } catch (Exception $e) {
            @unlink($sql);
            @unlink($gz);
            @unlink($final);
            $this->write_status(array(
                'last_error'    => $e->getMessage(),
                'last_error_at' => now_datetime(),
            ));
            log_message('error', 'Backup failed (' . $trigger . '): ' . $e->getMessage());
            throw ($e instanceof App_exception) ? $e : new App_exception('Backup failed: ' . $e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Backups in the main folder, newest first.
     *
     * @return array of name, size, created_at (Y-m-d H:i:s)
     */
    public function list_backups()
    {
        $dir = $this->cfg('backup_dir');
        if ( ! is_dir($dir)) {
            return array();
        }
        $out = array();
        foreach (scandir($dir) as $file) {
            if (preg_match(self::NAME_RE, $file, $m)) {
                $out[] = array(
                    'name'       => $file,
                    'size'       => filesize($dir . DIRECTORY_SEPARATOR . $file),
                    'created_at' => $m[1] . ' ' . $m[2] . ':' . $m[3] . ':' . $m[4],
                );
            }
        }
        usort($out, function ($a, $b) { return strcmp($b['name'], $a['name']); });
        return $out;
    }

    /**
     * Full path of a backup file, or NULL when the name is not a valid backup.
     */
    public function path_for($name)
    {
        $name = (string) $name;
        if ( ! preg_match(self::NAME_RE, $name)) {
            return NULL;
        }
        $path = $this->cfg('backup_dir') . DIRECTORY_SEPARATOR . $name;
        return is_file($path) ? $path : NULL;
    }

    /** @return array contents of status.json (empty array when none) */
    public function status()
    {
        $file = $this->cfg('backup_dir') . DIRECTORY_SEPARATOR . 'status.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), TRUE) : NULL;
        return is_array($data) ? $data : array();
    }

    /**
     * Problem to show admins, or NULL when backups are healthy.
     */
    public function problem()
    {
        $status = $this->status();
        $latest = $this->list_backups();
        $latest = $latest ? $latest[0] : NULL;

        if ( ! empty($status['last_error_at'])
            && ( ! $latest || $status['last_error_at'] > $latest['created_at'])) {
            return 'The last database backup failed (' . format_datetime($status['last_error_at']) . '): '
                . $status['last_error'];
        }
        if ( ! $latest) {
            return 'No database backup has been made yet.';
        }
        if (strtotime($latest['created_at']) < strtotime('-' . self::STALE_AFTER_DAYS . ' days')) {
            return 'The newest database backup is from ' . format_datetime($latest['created_at']) . '.';
        }
        return NULL;
    }

    /* ------------------------------------------------------------------ */

    private function has_backup_for($date)
    {
        $dir = $this->cfg('backup_dir');
        if ( ! is_dir($dir)) {
            return FALSE;
        }
        foreach (scandir($dir) as $file) {
            if (preg_match(self::NAME_RE, $file, $m) && $m[1] === $date) {
                return TRUE;
            }
        }
        return FALSE;
    }

    /** Run mysqldump into $file. */
    private function dump($file)
    {
        $db  = $this->CI->db;
        $dir = dirname($file);

        // Credentials go in a temporary option file, not on the command line,
        // so they do not show in the process list.
        $cnf = tempnam($dir, 'cnf');
        $err = tempnam($dir, 'err');
        if ($cnf === FALSE || $err === FALSE) {
            throw new RuntimeException('Cannot write to the backup folder.');
        }
        $q = function ($v) { return '"' . str_replace(array('\\', '"'), array('\\\\', '\\"'), (string) $v) . '"'; };
        $options = "[client]\nuser=" . $q($db->username) . "\npassword=" . $q($db->password)
            . "\nhost=" . $q($db->hostname) . "\n";
        if ( ! empty($db->port)) {
            $options .= 'port=' . (int) $db->port . "\n";
        }
        file_put_contents($cnf, $options);

        try {
            $cmd = array(
                $this->mysqldump_path(),
                '--defaults-extra-file=' . $cnf,   // must be the first option
                '--single-transaction',            // consistent InnoDB snapshot without locking the shop
                '--quick',
                '--routines',
                '--triggers',
                '--hex-blob',
                '--default-character-set=utf8mb4',
                '--result-file=' . $file,
                '--databases', $db->database,
            );
            $proc = proc_open($cmd, array(
                0 => array('pipe', 'r'),
                1 => array('file', $err, 'a'),
                2 => array('file', $err, 'a'),
            ), $pipes, NULL, NULL, array('bypass_shell' => TRUE));
            if ( ! is_resource($proc)) {
                throw new RuntimeException('Could not start mysqldump.');
            }
            fclose($pipes[0]);
            $code   = proc_close($proc);
            $output = trim((string) file_get_contents($err));

            if ($code !== 0) {
                throw new RuntimeException('mysqldump exited with code ' . $code
                    . ($output !== '' ? ': ' . mb_substr($output, 0, 300) : '. Check backup_mysqldump in application/config/backup.php.'));
            }
            if ( ! $this->dump_is_complete($file)) {
                throw new RuntimeException('mysqldump did not finish the file.');
            }
        } finally {
            @unlink($cnf);
            @unlink($err);
        }
    }

    /** mysqldump writes "-- Dump completed" as the last line of a finished dump. */
    private function dump_is_complete($file)
    {
        $size = is_file($file) ? filesize($file) : 0;
        if ($size === 0) {
            return FALSE;
        }
        $fh = fopen($file, 'rb');
        fseek($fh, max(0, $size - 200));
        $tail = fread($fh, 200);
        fclose($fh);
        return strpos($tail, '-- Dump completed') !== FALSE;
    }

    private function mysqldump_path()
    {
        $exe = DIRECTORY_SEPARATOR === '\\' ? 'mysqldump.exe' : 'mysqldump';

        $configured = trim((string) $this->cfg('backup_mysqldump'));
        if ($configured !== '') {
            if ( ! is_file($configured)) {
                throw new RuntimeException('mysqldump not found at ' . $configured . ' (application/config/backup.php).');
            }
            return $configured;
        }

        $candidates = array();
        $row = $this->CI->db->query('SELECT @@basedir AS basedir')->row_array();
        if ($row && $row['basedir'] !== '') {
            $candidates[] = rtrim($row['basedir'], '/\\') . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $exe;
        }
        $candidates[] = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return $exe; // last resort: rely on the PATH
    }

    private function compress($source, $target)
    {
        $in  = fopen($source, 'rb');
        $out = gzopen($target, 'wb6');
        if ( ! $in || ! $out) {
            throw new RuntimeException('Could not compress the backup.');
        }
        while ( ! feof($in)) {
            if (gzwrite($out, fread($in, 1048576)) === FALSE) {
                throw new RuntimeException('Could not write the compressed backup (disk full?).');
            }
        }
        fclose($in);
        gzclose($out);
        unlink($source);
    }

    /** @return string|NULL error message, or NULL when copied / turned off */
    private function copy_to_second_folder($file, $name)
    {
        $copy_dir = rtrim(trim((string) $this->cfg('backup_copy_dir')), '/\\');
        if ($copy_dir === '') {
            return NULL;
        }
        if ( ! is_dir($copy_dir) && ! @mkdir($copy_dir, 0775, TRUE)) {
            return 'Second folder ' . $copy_dir . ' does not exist and could not be created.';
        }
        if ( ! @copy($file, $copy_dir . DIRECTORY_SEPARATOR . $name)) {
            return 'Could not copy the backup to ' . $copy_dir . '.';
        }
        $this->prune($copy_dir);
        return NULL;
    }

    /** Delete backups older than backup_keep_days, keeping at least backup_min_keep. */
    private function prune($dir)
    {
        $keep_days = max(1, (int) $this->cfg('backup_keep_days'));
        $min_keep  = max(1, (int) $this->cfg('backup_min_keep'));
        $cutoff    = date('Y-m-d', strtotime('-' . $keep_days . ' days'));

        $names = array();
        foreach (scandir($dir) as $file) {
            if (preg_match(self::NAME_RE, $file, $m)) {
                $names[$file] = $m[1];
            }
        }
        krsort($names); // newest first
        $i = 0;
        foreach ($names as $file => $date) {
            if (++$i > $min_keep && $date < $cutoff) {
                @unlink($dir . DIRECTORY_SEPARATOR . $file);
            }
        }
    }

    private function backup_dir()
    {
        $dir = rtrim((string) $this->cfg('backup_dir'), '/\\');
        if ( ! is_dir($dir) && ! @mkdir($dir, 0775, TRUE)) {
            throw new App_exception('The backup folder ' . $dir . ' does not exist and could not be created.');
        }
        if ( ! is_writable($dir)) {
            throw new App_exception('The backup folder ' . $dir . ' is not writable.');
        }
        return $dir;
    }

    private function write_status(array $changes)
    {
        $file = $this->cfg('backup_dir') . DIRECTORY_SEPARATOR . 'status.json';
        @file_put_contents($file, json_encode(array_merge($this->status(), $changes), JSON_PRETTY_PRINT), LOCK_EX);
    }

    private function cfg($key)
    {
        return $this->CI->config->item($key, 'backup');
    }
}
