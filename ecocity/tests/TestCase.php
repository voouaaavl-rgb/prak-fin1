<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable; // Authenticatable — интерфейс пользователя, который может войти
use Illuminate\Foundation\Testing\TestCase as BaseTestCase; // BaseTestCase (псевдоним TestCase) — базовый класс тестов Laravel

/** Базовый класс тестов: при смене пользователя очищает сессию. */
abstract class TestCase extends BaseTestCase
{
    /**
     * AuthenticateSession сверяет хеш пароля в сессии с текущим пользователем;
     * при смене пользователя внутри одного теста сессия начинается заново,
     * как при входе с другого устройства.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($this->app['auth']->guard($guard)->id() !== $user->getAuthIdentifier()) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }
}
