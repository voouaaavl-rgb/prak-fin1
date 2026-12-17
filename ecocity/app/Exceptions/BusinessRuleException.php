<?php

namespace App\Exceptions;

use RuntimeException; // RuntimeException — стандартное исключение PHP

/**
 * Операция запрещена бизнес-правилами. Ничего не изменяется,
 * пользователь видит понятное сообщение о причине.
 */
class BusinessRuleException extends RuntimeException
{
    /** Создаёт исключение с текстом для пользователя и уровнем сообщения (error, warning, info). */
    public function __construct(string $message, private string $level = 'error')
    {
        parent::__construct($message);
    }

    /** Уровень флеш-сообщения, с которым ошибка будет показана на странице. */
    public function level(): string
    {
        return $this->level;
    }
}
