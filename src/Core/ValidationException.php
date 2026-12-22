<?php
declare(strict_types=1);

namespace App\Core;

/** Errores de validación con un mensaje por campo. */
class ValidationException extends \RuntimeException
{
    /** @param array<string,string> $errors */
    public function __construct(public readonly array $errors, string $message = '')
    {
        parent::__construct($message !== '' ? $message : (string) reset($errors));
    }
}
