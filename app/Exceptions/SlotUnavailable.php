<?php

namespace App\Exceptions;

use RuntimeException;

/** The requested time is no longer free for that artist. */
class SlotUnavailable extends RuntimeException
{
    public function __construct(string $message = 'That time has just been taken. Please choose another.')
    {
        parent::__construct($message);
    }
}
