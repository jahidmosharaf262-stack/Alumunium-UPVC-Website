<?php
declare(strict_types=1);

namespace App\Models;

/** A problem the user can fix. Its message is written for people and is safe to show. */
final class UserError extends \RuntimeException
{
}
