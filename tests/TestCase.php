<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** Berganti akun dalam satu uji setara dengan login baru: sidik kata sandi sesi lama dilupakan. */
    public function be(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->app['session']->forget('password_hash_'.($guard ?: 'web'));

        return parent::be($user, $guard);
    }
}
