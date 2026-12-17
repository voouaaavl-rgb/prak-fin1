<?php

namespace App\Exceptions;

use RuntimeException;

/** Оптимистическая блокировка: запись изменена после открытия формы */
class StaleModelException extends RuntimeException {}
