<?php

namespace App\Exceptions;

/**
 * Restore gagal dan rollback otomatis juga gagal.
 *
 * Aplikasi sengaja dibiarkan dalam maintenance mode agar tidak menyajikan
 * data setengah pulih. Admin harus memulihkan secara manual lewat CLI.
 */
class BackupRestoreCriticalException extends BackupException {}
