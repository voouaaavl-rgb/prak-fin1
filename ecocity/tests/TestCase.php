<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
