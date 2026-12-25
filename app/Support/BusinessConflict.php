<?php

namespace App\Support;

use RuntimeException;

class BusinessConflict extends RuntimeException
{
    /** @param array<string, mixed> $details */
    public function __construct(
        public readonly string $reason,
        string $message,
        public readonly array $details = [],
        public readonly int $status = 409,
    ) {
        parent::__construct($message);
    }
}
