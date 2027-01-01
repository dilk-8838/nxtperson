<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\ValidationException;

final class Reject
{
    /**
     * Refuse the request with a form error when the condition holds.
     * Pass a closure when the message reads a value that only exists in that case.
     *
     * @throws ValidationException
     */
    public static function if(mixed $condition, string $field, string|Closure $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages([$field => $message instanceof Closure ? $message() : $message]);
        }
    }
}
