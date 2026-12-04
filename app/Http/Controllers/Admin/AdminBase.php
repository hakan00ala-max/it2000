<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** Every admin controller declares $perm; it is checked before any action runs. */
abstract class AdminBase extends Controller
{
    protected string $perm = 'dashboard.view';

    public function callAction($method, $parameters)
    {
        abort_unless(staff_can($this->perm), 403, 'شما به این بخش دسترسی ندارید.');

        return $this->{$method}(...array_values($parameters));
    }

    protected function staffId(): ?int
    {
        return auth('staff')->id();
    }
}
