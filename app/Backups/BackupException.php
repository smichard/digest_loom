<?php

namespace App\Backups;

use RuntimeException;

/**
 * A backup, verification or restore that can't go on, with a message for the operator.
 */
class BackupException extends RuntimeException
{
}
