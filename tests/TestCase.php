<?php

namespace Tests;

use App\Models\StaffUser;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Signs a staff member in the way StaffAuthController does (including the session fingerprint). */
    protected function actingAsStaff(StaffUser $user): static
    {
        return $this->actingAs($user, 'staff')->withSession(['staff_fp' => $user->sessionFingerprint()]);
    }
}
