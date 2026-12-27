<?php
declare(strict_types=1);

namespace App\Core;

final class HttpError extends \RuntimeException
{
    public function __construct(string $message, int $status)
    {
        parent::__construct($message, $status);
    }
}
