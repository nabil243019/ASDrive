<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Admin (/admin) dan teknisi (/app) memakai guard terpisah ("web" dan "portal").
     * actingAs() tanpa guard menyalakan keduanya agar tes lama tetap berlaku; pemilihan guard tetap dilakukan
     * oleh middleware PilihGuardSesi menurut alamat, dan EnsureRole memeriksa peran seperti biasa.
     */
    public function actingAs(UserContract $user, $guard = null)
    {
        if ($guard === null) {
            foreach (['web', 'portal'] as $nama) {
                $this->app['auth']->guard($nama)->setUser($user);
            }
            $this->app['auth']->shouldUse('web');

            return $this;
        }

        return parent::actingAs($user, $guard);
    }
}
