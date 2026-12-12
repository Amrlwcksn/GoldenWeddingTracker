<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kegagalan backup/restore yang aman ditampilkan ke admin.
 *
 * Aplikasi tetap dapat melayani request karena proses restore sudah
 * dikembalikan ke kondisi semula (rollback) atau tidak pernah menyentuh data.
 */
class BackupException extends RuntimeException {}
