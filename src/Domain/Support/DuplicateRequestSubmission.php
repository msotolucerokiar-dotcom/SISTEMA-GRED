<?php

declare(strict_types=1);

namespace App\Domain\Support;

use RuntimeException;

final class DuplicateRequestSubmission extends RuntimeException
{
    public function __construct(public readonly string $publicCode)
    {
        parent::__construct('This submission has already created a request.');
    }
}
