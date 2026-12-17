<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Операция запрещена бизнес-правилами. Ничего не изменяется,
 * пользователь видит понятное сообщение о причине.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, private string $level = 'error')
    {
        parent::__construct($message);
    }

    public function level(): string
    {
        return $this->level;
    }
}
