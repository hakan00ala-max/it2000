<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Usage in routes: ->middleware(StaffCan::class.':products.edit_price') */
class StaffCan
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        abort_unless($request->user('staff')?->can($permission), 403, 'شما به این بخش دسترسی ندارید.');

        return $next($request);
    }
}
