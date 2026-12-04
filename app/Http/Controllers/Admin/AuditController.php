<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;

class AuditController extends AdminBase
{
    protected string $perm = 'staff.activity';

    public function index()
    {
        return view('admin.lists.audit', ['rows' => AuditLog::with('staff')->latest('id')->paginate(40)]);
    }
}
