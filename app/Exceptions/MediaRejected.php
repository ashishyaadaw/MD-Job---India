<?php

namespace App\Exceptions;

use RuntimeException;

/** An upload was refused; $field names the form input the message belongs to. */
class MediaRejected extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
