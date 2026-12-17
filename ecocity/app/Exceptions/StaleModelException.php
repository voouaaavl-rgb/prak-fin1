<?php

namespace App\Exceptions;

use RuntimeException; // RuntimeException — стандартное исключение PHP

/** Оптимистическая блокировка: запись изменена после открытия формы */
class StaleModelException extends RuntimeException {}
